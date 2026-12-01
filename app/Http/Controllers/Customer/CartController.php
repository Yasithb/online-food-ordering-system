<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Shopping cart. The customer ID always comes from the session (Auth::id()),
 * never from the request, so a customer can only ever touch their own cart.
 * Every price, subtotal and total shown is calculated by the SOAP service.
 */
class CartController extends Controller
{
    public function __construct(private readonly FoodServiceClient $soap) {}

    /** SOAP: getCart */
    public function index(Request $request): View
    {
        $cart = $this->soap->getCart(Auth::id());
        $request->session()->put('cart_count', $cart['itemCount']);

        return view('customer.cart', compact('cart'));
    }

    /** SOAP: addToCart */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'food_id' => 'required|integer|min:1',
            'quantity' => 'nullable|integer|min:1|max:50',
        ]);

        $cart = $this->soap->addToCart(Auth::id(), (int) $data['food_id'], (int) ($data['quantity'] ?? 1));
        $added = collect($cart['items'])->firstWhere('foodId', (int) $data['food_id']);

        return $this->respond($request, $cart, ($added['name'] ?? 'Item').' added to your cart.');
    }

    /** SOAP: updateCartItem */
    public function update(Request $request, int $foodId): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['quantity' => 'required|integer|min:1|max:50']);

        $cart = $this->soap->updateCartItem(Auth::id(), $foodId, (int) $data['quantity']);

        return $this->respond($request, $cart, 'Cart updated.');
    }

    /** SOAP: removeFromCart */
    public function destroy(Request $request, int $foodId): JsonResponse|RedirectResponse
    {
        $cart = $this->soap->removeFromCart(Auth::id(), $foodId);

        return $this->respond($request, $cart, 'Item removed from your cart.');
    }

    /** SOAP: clearCart */
    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        $cart = $this->soap->clearCart(Auth::id());

        return $this->respond($request, $cart, 'Your cart has been emptied.');
    }

    private function respond(Request $request, array $cart, string $message): JsonResponse|RedirectResponse
    {
        $request->session()->put('cart_count', $cart['itemCount']);

        if (! $request->expectsJson()) {
            return back()->with('success', $message);
        }

        return response()->json([
            'message' => $message,
            'cartCount' => $cart['itemCount'],
            'total' => money($cart['total']),
            'items' => array_map(fn (array $item) => [
                'foodId' => $item['foodId'],
                'quantity' => $item['quantity'],
                'subtotal' => money($item['subtotal']),
            ], $cart['items']),
        ]);
    }
}
