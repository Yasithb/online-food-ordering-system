<?php

namespace App\Services;

use App\Exceptions\ServiceException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\FoodItem;
use App\Models\User;
use App\Services\Concerns\ValidatesInput;

class CartService
{
    use ValidatesInput;

    /** Largest quantity of a single food item allowed in one cart. */
    public const MAX_QUANTITY = 50;

    public function get(mixed $customerId): Cart
    {
        $customerId = $this->requirePositiveId($customerId, 'customer ID');

        if (! User::whereKey($customerId)->exists()) {
            throw ServiceException::notFound("Customer #{$customerId} was not found.");
        }

        $cart = Cart::firstOrCreate(['user_id' => $customerId]);

        return $cart->load(['items' => fn ($items) => $items->orderBy('id'), 'items.foodItem.category']);
    }

    public function add(mixed $customerId, mixed $foodId, mixed $quantity): Cart
    {
        $quantity = $this->validQuantity($quantity);
        $cart = $this->get($customerId);
        $food = $this->food($foodId);

        if (! $food->availability) {
            throw ServiceException::conflict("\"{$food->name}\" is currently unavailable and cannot be added to the cart.");
        }

        $item = CartItem::firstOrNew(['cart_id' => $cart->id, 'food_item_id' => $food->id]);
        $newQuantity = (int) $item->quantity + $quantity;

        if ($newQuantity > self::MAX_QUANTITY) {
            throw ServiceException::validation('You can order at most '.self::MAX_QUANTITY.' of the same item.');
        }

        $item->quantity = $newQuantity;
        $item->save();

        return $this->get($customerId);
    }

    public function update(mixed $customerId, mixed $foodId, mixed $quantity): Cart
    {
        $quantity = $this->validQuantity($quantity);
        $item = $this->item($this->get($customerId), $foodId);

        $item->update(['quantity' => $quantity]);

        return $this->get($customerId);
    }

    public function remove(mixed $customerId, mixed $foodId): Cart
    {
        $this->item($this->get($customerId), $foodId)->delete();

        return $this->get($customerId);
    }

    public function clear(mixed $customerId): Cart
    {
        $cart = $this->get($customerId);
        $cart->items()->delete();

        return $this->get($customerId);
    }

    private function validQuantity(mixed $quantity): int
    {
        $data = $this->validate(['quantity' => $quantity], [
            'quantity' => 'required|integer|min:1|max:'.self::MAX_QUANTITY,
        ], [
            'quantity.min' => 'The quantity must be at least 1.',
            'quantity.max' => 'You can order at most '.self::MAX_QUANTITY.' of the same item.',
            'quantity.integer' => 'The quantity must be a whole number.',
        ]);

        return (int) $data['quantity'];
    }

    private function food(mixed $foodId): FoodItem
    {
        $foodId = $this->requirePositiveId($foodId, 'food ID');

        return FoodItem::find($foodId)
            ?? throw ServiceException::notFound("Food item #{$foodId} was not found.");
    }

    private function item(Cart $cart, mixed $foodId): CartItem
    {
        $foodId = $this->requirePositiveId($foodId, 'food ID');

        return $cart->items->firstWhere('food_item_id', $foodId)
            ?? throw ServiceException::notFound('That item is not in your cart.');
    }
}
