<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Support\ArrayPaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerController extends Controller
{
    /** SOAP: getAllCustomers (the response never contains passwords) */
    public function index(Request $request, FoodServiceClient $soap): View
    {
        $keyword = trim((string) $request->query('q', ''));

        $customers = collect($soap->getAllCustomers())
            ->when($keyword !== '', fn ($list) => $list->filter(
                fn (array $customer) => Str::contains($customer['name'], $keyword, true)
                    || Str::contains($customer['email'], $keyword, true)
                    || Str::contains((string) $customer['phone'], $keyword)
            ));

        return view('admin.customers.index', [
            'customers' => ArrayPaginator::paginate($customers, 12, $request),
            'keyword' => $keyword,
        ]);
    }
}
