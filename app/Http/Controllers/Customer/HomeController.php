<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(FoodServiceClient $soap): View
    {
        // SOAP: getFoodItems + getCategories
        $foods = collect($soap->getFoodItems());
        $categories = $soap->getCategories();

        $available = $foods->where('availability', true);
        $popular = $available->sortByDesc('totalSold')->take(4)->values();
        $featured = $available
            ->reject(fn (array $food) => $popular->contains('id', $food['id']))
            ->sortByDesc('id')->take(4)->values();

        return view('customer.home', [
            'categories' => $categories,
            'popular' => $popular,
            'featured' => $featured,
            'foodCount' => $foods->count(),
        ]);
    }
}
