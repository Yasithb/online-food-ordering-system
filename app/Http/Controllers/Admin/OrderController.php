<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Support\ArrayPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly FoodServiceClient $soap) {}

    /** SOAP: getAllOrders (status and date filters are applied by the service) */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(OrderStatus::values())],
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'q' => 'nullable|string|max:100',
        ]);

        $orders = collect($this->soap->getAllOrders([
            'status' => $filters['status'] ?? null,
            'dateFrom' => $filters['date_from'] ?? null,
            'dateTo' => $filters['date_to'] ?? null,
        ]));

        if ($keyword = trim((string) ($filters['q'] ?? ''))) {
            $orders = $orders->filter(fn (array $order) => Str::contains($order['orderNumber'], $keyword, true)
                || Str::contains($order['customerName'], $keyword, true));
        }

        return view('admin.orders.index', [
            'orders' => ArrayPaginator::paginate($orders, 12, $request),
            'total' => $orders->where('orderStatus', '!=', 'Cancelled')->sum('totalAmount'),
            'filters' => $filters,
            'statuses' => OrderStatus::values(),
        ]);
    }

    /** SOAP: getOrderDetails */
    public function show(int $orderId): View
    {
        $order = $this->soap->getOrderDetails($orderId);

        return view('admin.orders.show', [
            'order' => $order,
            'nextStatuses' => array_map(
                fn (OrderStatus $status) => $status->value,
                OrderStatus::from($order['orderStatus'])->allowedTransitions()
            ),
        ]);
    }

    /** SOAP: updateOrderStatus (the service validates the status transition) */
    public function updateStatus(Request $request, int $orderId): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(OrderStatus::values())]]);

        $order = $this->soap->updateOrderStatus($orderId, $data['status']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Order {$order['orderNumber']} is now {$order['orderStatus']}.",
                'status' => $order['orderStatus'],
            ]);
        }

        return back()->with('success', "Order {$order['orderNumber']} is now {$order['orderStatus']}.");
    }
}
