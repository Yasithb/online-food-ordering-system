<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * SOAP: registerCustomer. The SOAP service validates again, checks that
     * the email is unique and stores the password as a bcrypt hash.
     */
    public function store(Request $request, FoodServiceClient $soap): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:255',
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s\-]{9,20}$/'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)->letters()->numbers()],
        ], [
            'phone.regex' => 'Please enter a valid phone number, e.g. 0771234567.',
        ]);

        $customer = $soap->registerCustomer($data['name'], $data['email'], $data['phone'], $data['password']);

        Auth::loginUsingId($customer['id']);
        $request->session()->regenerate();
        $request->session()->put('cart_count', 0);

        return redirect()->route('menu.index')
            ->with('success', "Welcome to FoodHub, {$customer['name']}! Your account is ready.");
    }
}
