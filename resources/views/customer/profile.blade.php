@extends('layouts.app')

@section('title', 'My profile')

@section('content')
    <div class="container py-4" style="max-width: 960px">
        <h1 class="h2 mb-4">My profile</h1>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card text-center">
                    <div class="card-body p-4">
                        <span class="avatar mx-auto mb-3" style="width: 5rem; height: 5rem; font-size: 2rem">{{ strtoupper(mb_substr($customer['name'], 0, 1)) }}</span>
                        <h2 class="h5 mb-0">{{ $customer['name'] }}</h2>
                        <p class="text-muted small mb-3">{{ $customer['email'] }}</p>
                        <div class="row g-2">
                            <div class="col-6"><div class="bg-brand-soft rounded-3 p-2"><div class="fw-bold fs-5">{{ $orderCount }}</div><small class="text-muted">Orders</small></div></div>
                            <div class="col-6"><div class="bg-brand-soft rounded-3 p-2"><div class="fw-bold fs-6 pt-1">{{ number_format($totalSpent) }}</div><small class="text-muted">LKR spent</small></div></div>
                        </div>
                        <p class="small text-muted mt-3 mb-0"><i class="bi bi-calendar3 me-1"></i>Member since {{ \Carbon\Carbon::parse($customer['registeredAt'])->format('M Y') }}</p>
                    </div>
                    <div class="list-group list-group-flush text-start">
                        <a href="{{ route('orders.index') }}" class="list-group-item list-group-item-action"><i class="bi bi-receipt text-brand me-2"></i>My orders</a>
                        <a href="{{ route('cart.index') }}" class="list-group-item list-group-item-action"><i class="bi bi-bag text-brand me-2"></i>My cart</a>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><i class="bi bi-person-lines-fill text-brand me-2"></i>Personal information</h2>
                        <form method="POST" action="{{ route('profile.update') }}" data-loading novalidate>
                            @csrf @method('PUT')
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="name" class="form-label">Full name</label>
                                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $customer['name']) }}" required maxlength="100">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email address</label>
                                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $customer['email']) }}" required>
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone number</label>
                                    <input type="tel" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $customer['phone']) }}" required maxlength="20">
                                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <button type="submit" class="btn btn-brand mt-4">Save changes</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><i class="bi bi-shield-lock text-brand me-2"></i>Change password</h2>
                        <form method="POST" action="{{ route('profile.password') }}" data-loading novalidate>
                            @csrf @method('PUT')
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="current_password" class="form-label">Current password</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control @error('current_password', 'password') is-invalid @enderror" required autocomplete="current-password">
                                    @error('current_password', 'password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="new_password" class="form-label">New password</label>
                                    <input type="password" id="new_password" name="password" class="form-control @error('password', 'password') is-invalid @enderror" required autocomplete="new-password">
                                    @error('password', 'password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">At least 8 characters with letters and numbers.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label">Confirm new password</label>
                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" required autocomplete="new-password">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-outline-brand mt-4">Update password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
