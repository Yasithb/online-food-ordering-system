@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="container auth-wrap">
        <div class="card auth-card">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="display-5 mb-2">👋</div>
                    <h1 class="h3 mb-1">Welcome back</h1>
                    <p class="text-muted mb-0">Sign in to order food or manage the restaurant.</p>
                </div>

                <form method="POST" action="{{ route('login.store') }}" data-loading novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                               class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" required autocomplete="current-password"
                                   class="form-control @error('password') is-invalid @enderror" placeholder="Your password">
                            <button type="button" class="btn btn-light border" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="form-check mb-4">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                        <label class="form-check-label" for="remember">Keep me signed in</label>
                    </div>
                    <button type="submit" class="btn btn-brand btn-lg w-100">Sign in</button>
                </form>

                <p class="text-center text-muted mt-4 mb-0">New to FoodHub? <a href="{{ route('register') }}" class="fw-semibold">Create an account</a></p>

                @if (app()->environment('local'))
                    {{-- Development helper: only rendered when APP_ENV=local --}}
                    <!-- <div class="demo-box p-3 mt-4">
                        <div class="fw-bold mb-1"><i class="bi bi-tools me-1"></i>Demo accounts (development only)</div>
                        <div>Customer:
                            <button type="button" data-fill-login data-email="{{ config('foodhub.demo_customer.email') }}" data-password="{{ config('foodhub.demo_customer.password') }}">{{ config('foodhub.demo_customer.email') }}</button>
                        </div>
                        <div>Administrator:
                            <button type="button" data-fill-login data-email="{{ config('foodhub.admin.email') }}" data-password="{{ config('foodhub.admin.password') }}">{{ config('foodhub.admin.email') }}</button>
                        </div>
                        <div class="text-muted mt-1">Click an account to fill in the form.</div>
                    </div> -->
                @endif
            </div>
        </div>
    </div>
@endsection
