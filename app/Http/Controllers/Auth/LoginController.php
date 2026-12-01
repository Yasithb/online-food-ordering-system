<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\ServiceException;
use App\Exceptions\SoapServiceException;
use App\Http\Controllers\Controller;
use App\Services\Soap\Clients\FoodServiceClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Customers and administrators sign in with the same form.
     *
     * The credentials are verified by the SOAP operation loginCustomer. When
     * they are correct, a normal Laravel session is started for that user;
     * the role stored in the database decides where the user lands and what
     * the middleware lets them reach.
     */
    public function store(Request $request, FoodServiceClient $soap): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        try {
            $account = $soap->loginCustomer($credentials['email'], $credentials['password']);
        } catch (SoapServiceException $e) {
            if (! $e->is(ServiceException::UNAUTHORIZED, ServiceException::VALIDATION)) {
                throw $e;
            }

            return back()->withErrors(['email' => $e->getMessage()])->onlyInput('email');
        }

        Auth::loginUsingId($account['id'], $request->boolean('remember'));
        $request->session()->regenerate();

        if ($account['role'] === 'admin') {
            return redirect()->route('admin.dashboard')->with('success', "Welcome back, {$account['name']}!");
        }

        // Show the right number on the cart icon straight away.
        $request->session()->put('cart_count', $soap->getCart($account['id'])['itemCount']);

        return redirect()->intended(route('home'))->with('success', "Welcome back, {$account['name']}!");
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'You have been signed out.');
    }
}
