<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private readonly FoodServiceClient $soap) {}

    /** SOAP: getCategories */
    public function index(): View
    {
        return view('admin.categories.index', ['categories' => $this->soap->getCategories()]);
    }

    /** SOAP: addCategory */
    public function store(Request $request): RedirectResponse
    {
        $category = $this->soap->addCategory($this->validated($request));
        Cache::forget('nav_categories');

        return back()->with('success', "Category \"{$category['categoryName']}\" was added.");
    }

    /** SOAP: updateCategory */
    public function update(Request $request, int $categoryId): RedirectResponse
    {
        $category = $this->soap->updateCategory(['id' => $categoryId] + $this->validated($request));
        Cache::forget('nav_categories');

        return back()->with('success', "Category \"{$category['categoryName']}\" was updated.");
    }

    /** SOAP: deleteCategory (refused by the service while the category still has food items) */
    public function destroy(int $categoryId): RedirectResponse
    {
        $result = $this->soap->deleteCategory($categoryId);
        Cache::forget('nav_categories');

        return back()->with('success', $result['message']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
        ], [], ['category_name' => 'category name']);

        return ['categoryName' => $data['category_name'], 'description' => $data['description'] ?? null];
    }
}
