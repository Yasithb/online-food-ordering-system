<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Support\ArrayPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class FoodController extends Controller
{
    public function __construct(private readonly FoodServiceClient $soap) {}

    /** SOAP: getFoodItems + getCategories */
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category', 0);
        $availability = $request->query('availability');

        $foods = collect($this->soap->getFoodItems())
            ->when($keyword !== '', fn ($list) => $list->filter(fn (array $food) => Str::contains($food['name'], $keyword, true)))
            ->when($categoryId, fn ($list) => $list->where('categoryId', $categoryId))
            ->when(in_array($availability, ['1', '0'], true), fn ($list) => $list->where('availability', $availability === '1'))
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

        return view('admin.foods.index', [
            'foods' => ArrayPaginator::paginate($foods, 10, $request),
            'categories' => $this->soap->getCategories(),
            'filters' => ['q' => $keyword, 'category' => $categoryId, 'availability' => $availability],
        ]);
    }

    public function create(): View
    {
        return view('admin.foods.form', ['food' => null, 'categories' => $this->soap->getCategories()]);
    }

    /** SOAP: addFoodItem */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $image = $this->storeImage($request->file('image'));

        try {
            $food = $this->soap->addFoodItem($this->foodData($data, $image));
        } catch (Throwable $e) {
            $this->deleteImage($image);   // do not keep an image for a food item that was not created

            throw $e;
        }

        return redirect()->route('admin.foods.index')->with('success', "\"{$food['name']}\" was added to the menu.");
    }

    /** SOAP: getFoodById + getCategories */
    public function edit(int $foodId): View
    {
        return view('admin.foods.form', [
            'food' => $this->soap->getFoodById($foodId),
            'categories' => $this->soap->getCategories(),
        ]);
    }

    /** SOAP: getFoodById + updateFoodItem */
    public function update(Request $request, int $foodId): RedirectResponse
    {
        $data = $this->validated($request);
        $current = $this->soap->getFoodById($foodId);
        $image = $this->storeImage($request->file('image'));

        try {
            $food = $this->soap->updateFoodItem(['id' => $foodId] + $this->foodData($data, $image));
        } catch (Throwable $e) {
            $this->deleteImage($image);

            throw $e;
        }

        if ($image) {
            $this->deleteImage($current['image']);   // the old upload was replaced
        }

        return redirect()->route('admin.foods.index')->with('success', "\"{$food['name']}\" was updated.");
    }

    /** Quick available/unavailable switch. SOAP: getFoodById + updateFoodItem */
    public function toggleAvailability(Request $request, int $foodId): JsonResponse|RedirectResponse
    {
        $food = $this->soap->getFoodById($foodId);

        $updated = $this->soap->updateFoodItem([
            'id' => $food['id'],
            'categoryId' => $food['categoryId'],
            'name' => $food['name'],
            'description' => $food['description'],
            'price' => $food['price'],
            'image' => null,                       // keep the current image
            'availability' => ! $food['availability'],
        ]);

        $message = "\"{$updated['name']}\" is now ".($updated['availability'] ? 'available' : 'unavailable').'.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'availability' => $updated['availability']])
            : back()->with('success', $message);
    }

    /** SOAP: deleteFoodItem (soft delete - past orders keep their details) */
    public function destroy(int $foodId): RedirectResponse
    {
        $result = $this->soap->deleteFoodItem($foodId);

        return redirect()->route('admin.foods.index')->with('success', $result['message']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:150',
            'category_id' => 'required|integer|min:1',
            'description' => 'nullable|string|max:2000',
            'price' => 'required|numeric|min:0|max:9999999.99',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'availability' => 'nullable|boolean',
        ], [
            'price.min' => 'The price cannot be negative.',
            'image.max' => 'The image may not be larger than 2 MB.',
        ], ['category_id' => 'category']);
    }

    private function foodData(array $data, ?string $image): array
    {
        return [
            'categoryId' => (int) $data['category_id'],
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'image' => $image,
            'availability' => (bool) ($data['availability'] ?? false),
        ];
    }

    /** Store an upload in storage/app/public/foods and return its public path. */
    private function storeImage(?UploadedFile $file): ?string
    {
        return $file ? 'storage/'.$file->store('foods', 'public') : null;
    }

    /** Delete an uploaded image (bundled sample images are never deleted). */
    private function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'storage/foods/')) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
