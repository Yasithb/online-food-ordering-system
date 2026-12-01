@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('cart.index') }}">Cart</a></li>
                <li class="breadcrumb-item active">Checkout</li>
            </ol>
        </nav>
        <h1 class="h2 mb-4">Checkout</h1>

        <form method="POST" action="{{ route('checkout.store') }}" data-loading novalidate>
            @csrf
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card mb-4">
                        <div class="card-body p-4">
                            <h2 class="h5 mb-3"><i class="bi bi-person-circle text-brand me-2"></i>Customer information</h2>
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="small text-muted">Name</div>
                                    <div class="fw-semibold">{{ $customer['name'] }}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="small text-muted">Email</div>
                                    <div class="fw-semibold">{{ $customer['email'] }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body p-4">
                            <h2 class="h5 mb-3"><i class="bi bi-geo-alt text-brand me-2"></i>Delivery details</h2>
                            <div class="mb-3">
                                <label for="delivery_address" class="form-label">Delivery address <span class="text-danger">*</span></label>
                                <textarea id="delivery_address" name="delivery_address" rows="3" maxlength="500" required
                                          class="form-control @error('delivery_address') is-invalid @enderror"
                                          placeholder="House number, street, city">{{ old('delivery_address') }}</textarea>
                                @error('delivery_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div>
                                <label for="contact_phone" class="form-label">Contact number <span class="text-danger">*</span></label>
                                <input type="tel" id="contact_phone" name="contact_phone" required maxlength="20"
                                       class="form-control @error('contact_phone') is-invalid @enderror"
                                       value="{{ old('contact_phone', $customer['phone']) }}" placeholder="0771234567">
                                @error('contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Our rider will call this number when your food arrives.</div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body p-4">
                            <h2 class="h5 mb-3"><i class="bi bi-wallet2 text-brand me-2"></i>Payment method</h2>
                            @foreach ($paymentMethods as $method)
                                <label class="payment-option mb-2">
                                    <input type="radio" class="form-check-input mt-0" name="payment_method" value="{{ $method }}" @checked(old('payment_method', $paymentMethods[0]) === $method)>
                                    <i class="bi bi-cash-coin icon"></i>
                                    <span><strong class="d-block">{{ $method }}</strong><small class="text-muted">Pay in cash when your order is delivered.</small></span>
                                </label>
                            @endforeach
                            @error('payment_method')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card summary-card">
                        <div class="card-body p-4">
                            <h2 class="h5 mb-3">Order summary</h2>
                            <div class="d-grid gap-3 mb-3">
                                @foreach ($cart['items'] as $item)
                                    <div class="d-flex gap-3 align-items-center">
                                        <div class="thumb-sm thumb-xs"><x-food-image :path="$item['image']" :name="$item['name']" :hint="$item['categoryName']" /></div>
                                        <div class="flex-grow-1 min-w-0">
                                            <div class="fw-semibold text-truncate">{{ $item['name'] }}</div>
                                            <small class="text-muted">{{ $item['quantity'] }} × {{ money($item['unitPrice']) }}</small>
                                        </div>
                                        <span class="fw-semibold text-nowrap">{{ money($item['subtotal']) }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <hr>
                            <div class="summary-line"><span class="text-muted">Subtotal</span><span>{{ money($cart['total']) }}</span></div>
                            <div class="summary-line"><span class="text-muted">Delivery</span><span class="text-success fw-semibold">Free</span></div>
                            <hr>
                            <div class="summary-line summary-total"><span>Total</span><span class="text-brand">{{ money($cart['total']) }}</span></div>
                            <button type="submit" class="btn btn-brand btn-lg w-100 mt-3"><i class="bi bi-check2-circle me-1"></i>Place order</button>
                            <a href="{{ route('cart.index') }}" class="btn btn-link w-100 mt-1">Back to cart</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection
