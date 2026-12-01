<?php

namespace App\Services\Soap\Support;

use App\Models\Cart;
use App\Models\Category;
use App\Models\FoodItem;
use App\Models\Order;
use App\Models\User;

/**
 * Converts Eloquent models into the structures declared in the WSDL.
 * Only the fields listed here ever leave the server - passwords and other
 * internal columns are never part of a SOAP response.
 */
class SoapTypeMapper
{
    public static function money(mixed $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    /** WSDL lists are a wrapper element containing repeated <item> elements. */
    public static function list(iterable $items, callable $map): array
    {
        $list = [];
        foreach ($items as $item) {
            $list[] = $map($item);
        }

        return ['item' => $list];
    }

    public static function food(FoodItem $food): array
    {
        return [
            'id' => $food->id,
            'categoryId' => $food->category_id,
            'categoryName' => $food->category?->category_name,
            'name' => $food->name,
            'description' => $food->description,
            'price' => self::money($food->price),
            'image' => $food->image,
            'availability' => (bool) $food->availability,
            'totalSold' => (int) ($food->total_sold ?? 0),
        ];
    }

    public static function foods(iterable $foods): array
    {
        return self::list($foods, self::food(...));
    }

    public static function category(Category $category): array
    {
        return [
            'id' => $category->id,
            'categoryName' => $category->category_name,
            'description' => $category->description,
            'foodCount' => (int) ($category->food_items_count ?? 0),
        ];
    }

    public static function customer(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'registeredAt' => $user->created_at?->toIso8601String(),
            'orderCount' => isset($user->orders_count) ? (int) $user->orders_count : null,
            'totalSpent' => isset($user->orders_count) ? self::money($user->total_spent ?? 0) : null,
        ];
    }

    public static function cart(Cart $cart): array
    {
        $items = [];
        $totalCents = 0;
        $itemCount = 0;

        foreach ($cart->items as $item) {
            $food = $item->foodItem;
            if (! $food) {
                continue;
            }

            $unitCents = (int) round(((float) $food->price) * 100);
            $subtotalCents = $unitCents * $item->quantity;
            $totalCents += $subtotalCents;
            $itemCount += $item->quantity;

            $items[] = [
                'foodId' => $food->id,
                'name' => $food->name,
                'image' => $food->image,
                'categoryName' => $food->category?->category_name,
                'unitPrice' => self::money($unitCents / 100),
                'quantity' => $item->quantity,
                'subtotal' => self::money($subtotalCents / 100),
                'availability' => (bool) $food->availability,
            ];
        }

        return [
            'customerId' => $cart->user_id,
            'items' => ['item' => $items],
            'itemCount' => $itemCount,
            'total' => self::money($totalCents / 100),
        ];
    }

    public static function order(Order $order, bool $withItems = false): array
    {
        $items = [];
        if ($withItems) {
            foreach ($order->items as $item) {
                $items[] = [
                    'foodId' => $item->food_item_id,
                    'name' => $item->foodItem?->name ?? 'Removed item',
                    'image' => $item->foodItem?->image,
                    'quantity' => $item->quantity,
                    'unitPrice' => self::money($item->unit_price),
                    'subtotal' => self::money($item->subtotal),
                ];
            }
        }

        return [
            'id' => $order->id,
            'orderNumber' => $order->order_number,
            'customerId' => $order->user_id,
            'customerName' => $order->user?->name ?? 'Unknown',
            'customerEmail' => $order->user?->email ?? '',
            'totalAmount' => self::money($order->total_amount),
            'deliveryAddress' => $order->delivery_address,
            'contactPhone' => $order->contact_phone,
            'paymentMethod' => $order->payment_method,
            'paymentStatus' => $order->payment_status,
            'orderStatus' => $order->order_status,
            'orderDate' => $order->order_date->toIso8601String(),
            'itemCount' => $withItems ? (int) $order->items->sum('quantity') : (int) ($order->item_count ?? 0),
            'items' => ['item' => $items],
        ];
    }

    public static function orders(iterable $orders): array
    {
        return self::list($orders, fn (Order $order) => self::order($order));
    }

    public static function result(string $message): array
    {
        return ['success' => true, 'message' => $message];
    }

    public static function dashboard(array $stats): array
    {
        return [
            'totalCustomers' => $stats['total_customers'],
            'totalFoodItems' => $stats['total_food_items'],
            'totalOrders' => $stats['total_orders'],
            'totalSales' => self::money($stats['total_sales']),
            'pendingOrders' => $stats['pending_orders'],
            'todayOrders' => $stats['today_orders'],
            'todaySales' => self::money($stats['today_sales']),
            'statusSummary' => ['item' => $stats['status_summary']],
            'popularFoods' => self::popularFoods($stats['popular_foods']),
            'recentOrders' => self::orders($stats['recent_orders']),
            'dailySales' => self::dailySales($stats['daily_sales']),
        ];
    }

    public static function salesReport(array $report): array
    {
        return [
            'dateFrom' => $report['date_from'],
            'dateTo' => $report['date_to'],
            'totalOrders' => $report['total_orders'],
            'completedOrders' => $report['completed_orders'],
            'cancelledOrders' => $report['cancelled_orders'],
            'totalSales' => self::money($report['total_sales']),
            'averageOrderValue' => self::money($report['average_order_value']),
            'statusSummary' => ['item' => $report['status_summary']],
            'popularFoods' => self::popularFoods($report['popular_foods']),
            'dailySales' => self::dailySales($report['daily_sales']),
        ];
    }

    private static function popularFoods(array $rows): array
    {
        return self::list($rows, fn (array $row) => [
            'foodId' => $row['food_id'],
            'name' => $row['name'],
            'quantitySold' => $row['quantity_sold'],
            'revenue' => self::money($row['revenue']),
        ]);
    }

    private static function dailySales(array $rows): array
    {
        return self::list($rows, fn (array $row) => [
            'date' => $row['date'],
            'orderCount' => $row['order_count'],
            'sales' => self::money($row['sales']),
        ]);
    }
}
