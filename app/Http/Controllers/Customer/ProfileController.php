<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly FoodServiceClient $soap) {}

    /** SOAP: getCustomerProfile + getCustomerOrders */
    public function show(): View
    {
        $orders = collect($this->soap->getCustomerOrders(Auth::id()));

        return view('customer.profile', [
            'customer' => $this->soap->getCustomerProfile(Auth::id()),
            'orderCount' => $orders->count(),
            'totalSpent' => $orders->where('orderStatus', '!=', 'Cancelled')->sum('totalAmount'),
        ]);
    }

    /** SOAP: updateCustomerProfile */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{9,20}$/'],
        ], [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0771234567.',
        ]);

        $this->soap->updateCustomerProfile(Auth::id(), $data);

        return back()->with('success', 'Your profile has been updated.');
    }

    /** SOAP: changeCustomerPassword */
    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()],
        ]);

        $this->soap->changeCustomerPassword(Auth::id(), $data['current_password'], $data['password']);

        return back()->with('success', 'Your password has been changed.');
    }
}
