@extends('layouts.app')

@section('title', 'Create an account')

@section('content')
    <div class="container auth-wrap">
        <div class="card auth-card" style="width: min(100%, 520px)">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="display-5 mb-2">🍽️</div>
                    <h1 class="h3 mb-1">Create your account</h1>
                    <p class="text-muted mb-0">It takes less than a minute - then you can start ordering.</p>
                </div>

                <form method="POST" action="{{ route('register.store') }}" data-loading novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" required autofocus maxlength="100" autocomplete="name"
                               class="form-control @error('name') is-invalid @enderror" placeholder="Nimal Perera">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label for="email" class="form-label">Email address</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                                   class="form-control @error('email') is-invalid @enderror" placeholder="you@example.com">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label for="phone" class="form-label">Phone number</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel"
                                   class="form-control @error('phone') is-invalid @enderror" placeholder="0771234567">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" id="password" name="password" required autocomplete="new-password"
                                   class="form-control @error('password') is-invalid @enderror" placeholder="At least 8 characters">
                            <button type="button" class="btn btn-light border" data-toggle-password="#password" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Use at least 8 characters, including letters and numbers.</div>
                    </div>
                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                               class="form-control" placeholder="Type your password again">
                    </div>
                    <button type="submit" class="btn btn-brand btn-lg w-100">Create account</button>
                </form>

                <p class="text-center text-muted mt-4 mb-0">Already have an account? <a href="{{ route('login') }}" class="fw-semibold">Sign in</a></p>
            </div>
        </div>
    </div>
@endsection
