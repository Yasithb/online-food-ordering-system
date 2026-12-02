<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(private readonly FoodServiceClient $soap) {}

    /**
     * Orders still waiting for the administrator ("Pending").
     * An order stops being a notification as soon as its status changes.
     *
     * SOAP: getAllOrders (status filter)
     */
    public function orders(): JsonResponse
    {
        $pending = collect($this->soap->getAllOrders(['status' => 'Pending']))
            ->sortByDesc('orderDate')
            ->values();

        return response()->json([
            'count' => $pending->count(),
            'orders' => $pending->take(8)->map(fn (array $order) => [
                'id' => $order['id'],
                'orderNumber' => $order['orderNumber'],
                'customerName' => $order['customerName'],
                'total' => money($order['totalAmount']),
                'itemCount' => $order['itemCount'],
                'orderDate' => $order['orderDate'],
                'url' => route('admin.orders.show', $order['id']),
                'statusUrl' => route('admin.orders.status', $order['id']),
            ])->all(),
        ]);
    }
}
