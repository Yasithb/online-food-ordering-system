<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    /** SOAP: getCart + getCustomerProfile */
    public function create(FoodServiceClient $soap): View|RedirectResponse
    {
        $cart = $soap->getCart(Auth::id());

        if ($cart['itemCount'] === 0) {
            return redirect()->route('cart.index')->with('info', 'Your cart is empty. Add something tasty first!');
        }
        if (collect($cart['items'])->contains('availability', false)) {
            return redirect()->route('cart.index')
                ->with('error', 'Some items in your cart are no longer available. Please remove them to continue.');
        }

        return view('customer.checkout', [
            'cart' => $cart,
            'customer' => $soap->getCustomerProfile(Auth::id()),
            'paymentMethods' => Order::PAYMENT_METHODS,
        ]);
    }

    /**
     * SOAP: placeOrder. Only the delivery details are sent - the SOAP service
     * reads the cart and the current prices from the database itself and
     * calculates the total inside a transaction.
     */
    public function store(Request $request, FoodServiceClient $soap): RedirectResponse
    {
        $data = $request->validate([
            'delivery_address' => 'required|string|min:10|max:500',
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{9,20}$/'],
            'payment_method' => ['required', Rule::in(Order::PAYMENT_METHODS)],
        ], [
            'delivery_address.min' => 'Please enter your full delivery address (at least 10 characters).',
            'contact_phone.regex' => 'Please enter a valid contact number, e.g. 0771234567.',
        ]);

        $order = $soap->placeOrder(Auth::id(), $data['delivery_address'], $data['contact_phone'], $data['payment_method']);

        $request->session()->put('cart_count', 0);

        return redirect()->route('orders.confirmation', $order['id'])
            ->with('success', 'Your order has been placed!');
    }
}
