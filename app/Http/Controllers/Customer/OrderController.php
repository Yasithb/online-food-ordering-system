<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use App\Support\ArrayPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * A customer's own orders. Ownership is enforced by the SOAP service: asking
 * for somebody else's order produces a SOAP Fault (FORBIDDEN), which is shown
 * as a 403 page.
 */
class OrderController extends Controller
{
    public function __construct(private readonly FoodServiceClient $soap) {}

    /** SOAP: getCustomerOrders */
    public function index(Request $request): View
    {
        $orders = $this->soap->getCustomerOrders(Auth::id());

        return view('customer.orders', [
            'orders' => ArrayPaginator::paginate($orders, 8, $request),
            'activeCount' => collect($orders)->whereNotIn('orderStatus', ['Completed', 'Cancelled'])->count(),
        ]);
    }

    /** SOAP: getOrderDetails */
    public function show(int $orderId): View
    {
        return view('customer.order-details', ['order' => $this->soap->getOrderDetails($orderId)]);
    }

    /** Order confirmation shown right after checkout. SOAP: getOrderDetails */
    public function confirmation(int $orderId): View
    {
        return view('customer.order-confirmation', ['order' => $this->soap->getOrderDetails($orderId)]);
    }

    /** Current status as JSON - polled by the tracking page. SOAP: getOrderDetails */
    public function status(int $orderId): JsonResponse
    {
        $order = $this->soap->getOrderDetails($orderId);

        return response()->json([
            'orderStatus' => $order['orderStatus'],
            'paymentStatus' => $order['paymentStatus'],
        ]);
    }

    /** A customer may cancel an order that is still pending. SOAP: updateOrderStatus */
    public function cancel(int $orderId): RedirectResponse
    {
        $order = $this->soap->updateOrderStatus($orderId, 'Cancelled');

        return redirect()->route('orders.show', $order['id'])
            ->with('success', "Order {$order['orderNumber']} has been cancelled.");
    }
}
