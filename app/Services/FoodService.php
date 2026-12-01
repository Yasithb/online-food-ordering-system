<?php

namespace App\Services;

use App\Exceptions\ServiceException;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\FoodItem;
use App\Services\Concerns\ValidatesInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class FoodService
{
    use ValidatesInput;

    /** Base query: every food item with its category and total units sold. */
    private function query(): Builder
    {
        return FoodItem::query()
            ->with('category')
            ->withSum([
                'orderItems as total_sold' => fn ($items) => $items->whereHas('order', fn ($order) => $order->countable()),
            ], 'quantity');
    }

    public function all(): Collection
    {
        return $this->query()->orderByDesc('availability')->orderBy('name')->get();
    }

    public function find(mixed $foodId): FoodItem
    {
        $foodId = $this->requirePositiveId($foodId, 'food ID');

        return $this->query()->find($foodId)
            ?? throw ServiceException::notFound("Food item #{$foodId} was not found.");
    }

    public function byCategory(mixed $categoryId): Collection
    {
        $categoryId = $this->requirePositiveId($categoryId, 'category ID');

        if (! Category::whereKey($categoryId)->exists()) {
            throw ServiceException::notFound("Category #{$categoryId} was not found.");
        }

        return $this->query()->where('category_id', $categoryId)
            ->orderByDesc('availability')->orderBy('name')->get();
    }

    public function search(mixed $keyword): Collection
    {
        $keyword = trim((string) $keyword);
        $this->validate(['keyword' => $keyword], ['keyword' => 'required|string|max:100'], [
            'keyword.required' => 'Please enter a search keyword.',
        ]);

        // "!" is used as the LIKE escape character so it works on MySQL and SQLite alike.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';

        return $this->query()
            ->where(function (Builder $query) use ($pattern) {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("description LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderByDesc('availability')->orderBy('name')->get();
    }

    public function create(array $data): FoodItem
    {
        $food = FoodItem::create($this->validated($data));

        return $this->find($food->id);
    }

    public function update(mixed $foodId, array $data): FoodItem
    {
        $food = $this->find($foodId);
        $validated = $this->validated($data);

        // No new image supplied: keep the current one.
        if (empty($validated['image'])) {
            unset($validated['image']);
        }

        $food->update($validated);

        return $this->find($food->id);
    }

    /**
     * Remove a food item from the menu. The row is soft deleted so existing
     * orders keep their history; it is also removed from every cart.
     */
    public function delete(mixed $foodId): FoodItem
    {
        $food = $this->find($foodId);

        DB::transaction(function () use ($food) {
            CartItem::where('food_item_id', $food->id)->delete();
            $food->delete();
        });

        return $food;
    }

    private function validated(array $data): array
    {
        $data['name'] = trim((string) ($data['name'] ?? ''));

        return $this->validate($data, [
            'category_id' => 'required|integer|exists:categories,id',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0|max:9999999.99',
            'image' => 'nullable|string|max:255',
            'availability' => 'required|boolean',
        ], [
            'category_id.exists' => 'The selected category does not exist.',
            'price.min' => 'The price cannot be negative.',
        ], ['category_id' => 'category']);
    }
}
