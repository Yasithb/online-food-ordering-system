<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** SOAP: getDashboardStatistics */
    public function index(FoodServiceClient $soap): View
    {
        return view('admin.dashboard', ['stats' => $soap->getDashboardStatistics()]);
    }
}
