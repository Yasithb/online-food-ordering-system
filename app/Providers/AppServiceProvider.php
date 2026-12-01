<?php

namespace App\Providers;

use App\Exceptions\SoapServiceException;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One SOAP client per HTTP request, so every SOAP call made while
        // building a page is recorded in the same place (SOAP inspector).
        $this->app->scoped(FoodServiceClient::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Categories for the navigation bar (SOAP: getCategories), cached for a
        // minute so the menu does not cost an extra SOAP call on every page.
        View::composer('layouts.app', function ($view) {
            $categories = Cache::get('nav_categories');

            if ($categories === null) {
                try {
                    $categories = $this->app->make(FoodServiceClient::class)->getCategories();
                    Cache::put('nav_categories', $categories, 60);
                } catch (SoapServiceException) {
                    $categories = [];   // the page itself will report the problem
                }
            }

            $view->with('navCategories', $categories);
        });
    }
}
