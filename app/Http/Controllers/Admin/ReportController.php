<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** SOAP: getSalesReport */
    public function index(Request $request, FoodServiceClient $soap): View
    {
        $filters = $request->validate([
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
        ]);

        return view('admin.reports.index', [
            'report' => $soap->getSalesReport($filters['date_from'] ?? null, $filters['date_to'] ?? null),
        ]);
    }
}
