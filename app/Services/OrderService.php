<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\ServiceException;
use App\Models\Cart;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\User;
use App\Services\Concerns\ValidatesInput;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderService
{
    use ValidatesInput;

    /**
     * Turn the customer's cart into an order.
     *
     * Prices and totals are always taken from the database - nothing sent by
     * the browser is trusted. Everything runs in one transaction, so a failure
     * at any step leaves no partial order behind and keeps the cart intact.
     */
    public function place(mixed $customerId, mixed $deliveryAddress, mixed $contactPhone, mixed $paymentMethod): Order
    {
        $customerId = $this->requirePositiveId($customerId, 'customer ID');

        $data = $this->validate([
            'delivery_address' => trim((string) $deliveryAddress),
            'contact_phone' => $this->normalizePhone($contactPhone),
            'payment_method' => trim((string) $paymentMethod),
        ], [
            'delivery_address' => 'required|string|min:10|max:500',
            'contact_phone' => ['required', self::PHONE_RULE],
            'payment_method' => ['required', Rule::in(Order::PAYMENT_METHODS)],
        ], [
            'delivery_address.min' => 'Please enter your full delivery address (at least 10 characters).',
            'contact_phone.regex' => 'Please enter a valid contact number (9 to 15 digits).',
            'payment_method.in' => 'The selected payment method is not supported.',
        ]);

        return DB::transaction(function () use ($customerId, $data) {
            if (! User::whereKey($customerId)->exists()) {
                throw ServiceException::notFound("Customer #{$customerId} was not found.");
            }

            $cart = Cart::where('user_id', $customerId)->lockForUpdate()->first();
            $cartItems = $cart ? $cart->items()->orderBy('id')->get() : collect();

            if ($cartItems->isEmpty()) {
                throw ServiceException::validation('Your cart is empty. Add some food before placing an order.');
            }

            // Current menu data straight from the database (soft-deleted items are excluded).
            $foods = FoodItem::whereIn('id', $cartItems->pluck('food_item_id'))->get()->keyBy('id');

            $lines = [];
            $totalCents = 0;

            foreach ($cartItems as $cartItem) {
                $food = $foods->get($cartItem->food_item_id);

                if (! $food) {
                    throw ServiceException::conflict('An item in your cart is no longer on the menu. Please review your cart.');
                }
                if (! $food->availability) {
                    throw ServiceException::conflict("\"{$food->name}\" is currently unavailable. Please remove it from your cart to continue.");
                }
                if ($cartItem->quantity < 1) {
                    throw ServiceException::validation("The quantity for \"{$food->name}\" is invalid.");
                }

                // Work in cents to avoid floating point rounding problems.
                $unitCents = (int) round(((float) $food->price) * 100);
                $subtotalCents = $unitCents * $cartItem->quantity;
                $totalCents += $subtotalCents;

                $lines[] = [
                    'food_item_id' => $food->id,
                    'quantity' => $cartItem->quantity,
                    'unit_price' => $unitCents / 100,
                    'subtotal' => $subtotalCents / 100,
                ];
            }

            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $customerId,
                'total_amount' => $totalCents / 100,
                'delivery_address' => $data['delivery_address'],
                'contact_phone' => $data['contact_phone'],
                'payment_method' => $data['payment_method'],
                'payment_status' => Order::PAYMENT_PENDING,
                'order_status' => OrderStatus::Pending->value,
                'order_date' => now(),
            ]);

            $order->items()->createMany($lines);
            $cart->items()->delete();

            return $this->find($order->id);
        });
    }

    public function find(mixed $orderId): Order
    {
        $orderId = $this->requirePositiveId($orderId, 'order ID');

        return Order::with(['user', 'items.foodItem'])->find($orderId)
            ?? throw ServiceException::notFound("Order #{$orderId} was not found.");
    }

    public function forCustomer(mixed $customerId): Collection
    {
        $customerId = $this->requirePositiveId($customerId, 'customer ID');

        return $this->listQuery()->where('user_id', $customerId)->get();
    }

    /**
     * All orders, optionally filtered by status and order date range.
     *
     * @param  array{status?: ?string, date_from?: ?string, date_to?: ?string}  $filter
     */
    public function all(array $filter = []): Collection
    {
        $filter = $this->validate(array_filter($filter, fn ($value) => $value !== null && $value !== ''), [
            'status' => ['nullable', Rule::in(OrderStatus::values())],
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
        ], [
            'status.in' => 'Invalid order status. Allowed values: '.implode(', ', OrderStatus::values()).'.',
            'date_from.date_format' => 'The start date must use the format YYYY-MM-DD.',
            'date_to.date_format' => 'The end date must use the format YYYY-MM-DD.',
            'date_to.after_or_equal' => 'The end date must not be before the start date.',
        ]);

        return $this->listQuery()
            ->when($filter['status'] ?? null, fn ($query, $status) => $query->where('order_status', $status))
            ->when($filter['date_from'] ?? null, fn ($query, $date) => $query->where('order_date', '>=', $date.' 00:00:00'))
            ->when($filter['date_to'] ?? null, fn ($query, $date) => $query->where('order_date', '<=', $date.' 23:59:59'))
            ->get();
    }

    public function updateStatus(mixed $orderId, mixed $status): Order
    {
        $order = $this->find($orderId);
        $next = OrderStatus::tryFrom(ucfirst(strtolower(trim((string) $status))));

        if (! $next) {
            throw ServiceException::validation('Invalid order status. Allowed values: '.implode(', ', OrderStatus::values()).'.');
        }

        $current = $order->status();

        if ($current === $next) {
            throw ServiceException::conflict("This order is already {$current->value}.");
        }
        if (! $current->canTransitionTo($next)) {
            $allowed = array_map(fn (OrderStatus $s) => $s->value, $current->allowedTransitions());

            throw ServiceException::conflict(
                "An order that is {$current->value} cannot be changed to {$next->value}. ".
                ($allowed ? 'Allowed next status: '.implode(' or ', $allowed).'.' : 'This order is closed.')
            );
        }

        $order->update([
            'order_status' => $next->value,
            'payment_status' => match ($next) {
                OrderStatus::Completed => Order::PAYMENT_PAID,
                OrderStatus::Cancelled => Order::PAYMENT_CANCELLED,
                default => $order->payment_status,
            },
        ]);

        return $this->find($order->id);
    }

    private function listQuery()
    {
        return Order::with('user')
            ->withSum('items as item_count', 'quantity')
            ->orderByDesc('order_date')->orderByDesc('id');
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
