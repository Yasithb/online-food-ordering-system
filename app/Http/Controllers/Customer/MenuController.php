<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Support\ArrayPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    private const SORTS = [
        'recommended' => 'Recommended',
        'popular' => 'Most popular',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'name' => 'Name: A to Z',
    ];

    /** Menu page with search, category filter and sorting. */
    public function index(Request $request, FoodServiceClient $soap): View
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $categoryId = (int) $request->query('category', 0);
        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'recommended';

        $categories = $soap->getCategories();

        // SOAP: searchFood / getFoodByCategory / getFoodItems
        if ($keyword !== '') {
            $foods = collect($soap->searchFood($keyword))
                ->when($categoryId, fn ($list) => $list->where('categoryId', $categoryId));
        } elseif ($categoryId) {
            $foods = collect($soap->getFoodByCategory($categoryId));
        } else {
            $foods = collect($soap->getFoodItems());
        }

        $foods = match ($sort) {
            'popular' => $foods->sortByDesc('totalSold'),
            'price_asc' => $foods->sortBy('price'),
            'price_desc' => $foods->sortByDesc('price'),
            'name' => $foods->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
            default => $foods,
        };

        return view('customer.menu', [
            'foods' => ArrayPaginator::paginate($foods, 12, $request),
            'categories' => $categories,
            'activeCategory' => collect($categories)->firstWhere('id', $categoryId),
            'keyword' => $keyword,
            'sort' => $sort,
            'sorts' => self::SORTS,
        ]);
    }

    /** Food details page. SOAP: getFoodById (+ getFoodByCategory for "you may also like"). */
    public function show(int $foodId, FoodServiceClient $soap): View
    {
        $food = $soap->getFoodById($foodId);

        $related = $food['categoryId']
            ? collect($soap->getFoodByCategory($food['categoryId']))
                ->where('id', '!=', $food['id'])->where('availability', true)->take(4)->values()
            : collect();

        return view('customer.food-details', compact('food', 'related'));
    }

    /** Live search suggestions for the search box (JSON). SOAP: searchFood. */
    public function suggest(Request $request, FoodServiceClient $soap): JsonResponse
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        if (mb_strlen($keyword) < 2) {
            return response()->json([]);
        }

        return response()->json(
            collect($soap->searchFood($keyword))->take(6)->map(fn (array $food) => [
                'id' => $food['id'],
                'name' => $food['name'],
                'category' => $food['categoryName'],
                'price' => money($food['price']),
                'image' => food_image($food['image']),
                'emoji' => food_emoji($food['categoryName'].' '.$food['name']),
                'available' => $food['availability'],
                'url' => route('menu.show', $food['id']),
            ])->values()
        );
    }
}
