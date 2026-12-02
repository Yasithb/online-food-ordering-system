<?php

use App\Exceptions\SoapServiceException;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsCustomer;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // SOAP endpoint: stateless, no session/CSRF middleware.
            Route::group([], base_path('routes/soap.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'customer' => EnsureUserIsCustomer::class,
        ]);

        // Behind a tunnel / reverse proxy (localtunnel, ngrok, ...): honour X-Forwarded-Proto/Host
        // so generated URLs are https and assets are not blocked as mixed content.
        $middleware->trustProxies(at: '*');

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(
            fn (Request $request) => $request->user()?->isAdmin() ? route('admin.dashboard') : route('home')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Only log SOAP problems that are not the user's fault.
        $exceptions->report(function (SoapServiceException $e) {
            if (! $e->is(SoapServiceException::UNAVAILABLE, SoapServiceException::SERVER_ERROR)) {
                return false;
            }
        });

        // Turn a failed SOAP call (SOAP Fault) into a friendly browser response.
        $exceptions->render(function (SoapServiceException $e, Request $request) {
            $status = $e->httpStatus();

            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], $status);
            }

            if ($e->isUserError()) {
                if (! $request->isMethod('GET')) {
                    return back()->withInput($request->except(['password', 'password_confirmation', 'current_password']))
                        ->with('error', $e->getMessage());
                }
                if ($request->getQueryString()) {
                    return redirect()->to($request->url())->with('error', $e->getMessage());
                }
            }

            return response()->view('errors.service', [
                'status' => $status,
                'message' => $e->is(SoapServiceException::SERVER_ERROR, 'UNAUTHORIZED')
                    ? 'Something went wrong while talking to the food ordering service. Please try again.'
                    : $e->getMessage(),
                'unavailable' => $e->is(SoapServiceException::UNAVAILABLE),
            ], $status);
        });
    })->create();
