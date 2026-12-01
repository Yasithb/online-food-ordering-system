@extends('layouts.app')

@section('title', 'Your cart')

@section('content')
    <div class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h2 mb-0">Your cart</h1>
                <p class="text-muted mb-0"><span data-cart-items>{{ $cart['itemCount'] }}</span> item(s) ready to order</p>
            </div>
            @if ($cart['items'])
                <form method="POST" action="{{ route('cart.clear') }}" data-confirm="Remove every item from your cart?" data-confirm-button="Yes, empty my cart">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3 me-1"></i>Empty cart</button>
                </form>
            @endif
        </div>

        @if (! $cart['items'])
            <div class="card empty-state">
                <span class="emoji">🛒</span>
                <h2 class="h5 text-body">Your cart is empty</h2>
                <p>Looks like you haven't added anything yet. Let's fix that!</p>
                <div><a href="{{ route('menu.index') }}" class="btn btn-brand btn-lg">Browse the menu</a></div>
            </div>
        @else
            @php($hasUnavailable = collect($cart['items'])->contains('availability', false))

            <div class="row g-4">
                <div class="col-lg-8">
                    @if ($hasUnavailable)
                        <div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i> Some items are no longer available. Remove them to continue to checkout.</div>
                    @endif

                    <div class="card" data-cart>
                        <div class="list-group list-group-flush">
                            @foreach ($cart['items'] as $item)
                                <div class="list-group-item cart-row p-3" data-food-id="{{ $item['foodId'] }}" data-update-url="{{ route('cart.update', $item['foodId']) }}">
                                    <div class="d-flex gap-3 align-items-center">
                                        <a href="{{ route('menu.show', $item['foodId']) }}" class="thumb-sm">
                                            <x-food-image :path="$item['image']" :name="$item['name']" :hint="$item['categoryName']" />
                                        </a>
                                        <div class="flex-grow-1 min-w-0">
                                            <a href="{{ route('menu.show', $item['foodId']) }}" class="fw-bold text-body d-block text-truncate">{{ $item['name'] }}</a>
                                            <div class="small text-muted">{{ money($item['unitPrice']) }} each</div>
                                            @unless ($item['availability'])
                                                <span class="badge text-bg-secondary mt-1">Currently unavailable</span>
                                            @endunless
                                            <div class="d-flex d-sm-none justify-content-between align-items-center mt-2">
                                                <strong class="price" data-subtotal>{{ money($item['subtotal']) }}</strong>
                                            </div>
                                        </div>

                                        {{-- Quantity: live update with JavaScript, plain form as a fallback --}}
                                        <form method="POST" action="{{ route('cart.update', $item['foodId']) }}" class="d-flex align-items-center gap-1">
                                            @csrf @method('PATCH')
                                            <div class="qty">
                                                <button type="button" data-qty-step="-1" aria-label="Decrease quantity">−</button>
                                                <input type="number" name="quantity" value="{{ $item['quantity'] }}" data-previous="{{ $item['quantity'] }}" min="1" max="50" inputmode="numeric" aria-label="Quantity of {{ $item['name'] }}">
                                                <button type="button" data-qty-step="1" aria-label="Increase quantity">+</button>
                                            </div>
                                            <noscript><button class="btn btn-sm btn-light">Update</button></noscript>
                                        </form>

                                        <strong class="price text-end d-none d-sm-block" style="min-width: 7.5rem" data-subtotal>{{ money($item['subtotal']) }}</strong>

                                        <form method="POST" action="{{ route('cart.destroy', $item['foodId']) }}" data-remove-item>
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-light text-danger" title="Remove {{ $item['name'] }}" aria-label="Remove {{ $item['name'] }}"><i class="bi bi-trash3"></i></button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <a href="{{ route('menu.index') }}" class="btn btn-light mt-3"><i class="bi bi-arrow-left me-1"></i> Continue shopping</a>
                </div>

                <div class="col-lg-4">
                    <div class="card summary-card">
                        <div class="card-body p-4">
                            <h2 class="h5 mb-3">Order summary</h2>
                            <div class="summary-line"><span class="text-muted">Subtotal (<span data-cart-items>{{ $cart['itemCount'] }}</span> items)</span><span data-cart-total>{{ money($cart['total']) }}</span></div>
                            <div class="summary-line"><span class="text-muted">Delivery</span><span class="text-success fw-semibold">Free</span></div>
                            <hr>
                            <div class="summary-line summary-total"><span>Total</span><span class="text-brand" data-cart-total>{{ money($cart['total']) }}</span></div>
                            <p class="small text-muted">Prices and totals are calculated on the server.</p>
                            <a href="{{ route('checkout.create') }}" class="btn btn-brand btn-lg w-100 {{ $hasUnavailable ? 'disabled' : '' }}">
                                Proceed to checkout <i class="bi bi-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
