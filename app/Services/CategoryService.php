<?php

namespace App\Services;

use App\Exceptions\ServiceException;
use App\Models\Category;
use App\Services\Concerns\ValidatesInput;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

class CategoryService
{
    use ValidatesInput;

    public function all(): Collection
    {
        return Category::withCount('foodItems')->orderBy('category_name')->get();
    }

    public function find(mixed $categoryId): Category
    {
        $categoryId = $this->requirePositiveId($categoryId, 'category ID');

        return Category::withCount('foodItems')->find($categoryId)
            ?? throw ServiceException::notFound("Category #{$categoryId} was not found.");
    }

    public function create(array $data): Category
    {
        $category = Category::create($this->validated($data));

        return $this->find($category->id);
    }

    public function update(mixed $categoryId, array $data): Category
    {
        $category = $this->find($categoryId);
        $category->update($this->validated($data, $category->id));

        return $this->find($category->id);
    }

    /**
     * A category can only be deleted when no food item on the menu uses it.
     */
    public function delete(mixed $categoryId): Category
    {
        $category = $this->find($categoryId);

        if ($category->food_items_count > 0) {
            throw ServiceException::conflict(
                "\"{$category->category_name}\" still contains {$category->food_items_count} food item(s). ".
                'Move or delete them before deleting this category.'
            );
        }

        $category->delete();

        return $category;
    }

    private function validated(array $data, ?int $ignoreId = null): array
    {
        $data['category_name'] = trim((string) ($data['category_name'] ?? ''));

        return $this->validate($data, [
            'category_name' => ['required', 'string', 'max:100', Rule::unique('categories', 'category_name')->ignore($ignoreId)],
            'description' => 'nullable|string|max:1000',
        ], [
            'category_name.unique' => 'A category with this name already exists.',
        ], ['category_name' => 'category name']);
    }
}
