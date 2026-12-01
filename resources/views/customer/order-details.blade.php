@extends('layouts.app')

@section('title', 'Order '.$order['orderNumber'])

@section('content')
    <div class="container py-4" style="max-width: 900px">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">My orders</a></li>
                <li class="breadcrumb-item active">{{ $order['orderNumber'] }}</li>
            </ol>
        </nav>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h3 order-number mb-1">{{ $order['orderNumber'] }}</h1>
                <p class="text-muted mb-0">Placed on {{ \Carbon\Carbon::parse($order['orderDate'])->format('l, d M Y \a\t h:i A') }}</p>
            </div>
            <x-status-badge :status="$order['orderStatus']" class="fs-6 px-3 py-2" />
        </div>

        {{-- Live tracking: the page asks for the current status every 10 seconds --}}
        <div class="card mb-4" data-order-status-url="{{ route('orders.status', $order['id']) }}" data-order-status="{{ $order['orderStatus'] }}">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h5 mb-0"><i class="bi bi-geo text-brand me-2"></i>Order tracking</h2>
                    @unless (in_array($order['orderStatus'], ['Completed', 'Cancelled']))
                        <small class="text-muted"><span class="spinner-grow spinner-grow-sm text-success me-1" style="width: .6rem; height: .6rem"></span>Updating live</small>
                    @endunless
                </div>
                <x-order-tracker :status="$order['orderStatus']" />

                @if ($order['orderStatus'] === 'Pending')
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top pt-3 mt-3">
                        <small class="text-muted">Changed your mind? You can cancel until the restaurant confirms your order.</small>
                        <form method="POST" action="{{ route('orders.cancel', $order['id']) }}" data-confirm="Cancel order {{ $order['orderNumber'] }}? This cannot be undone." data-confirm-button="Yes, cancel order">
                            @csrf
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i>Cancel order</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-7">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><i class="bi bi-bag-check text-brand me-2"></i>Items</h2>
                        @include('partials.order-items')
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card h-100">
                    <div class="card-body p-4 d-grid gap-3 align-content-start">
                        <h2 class="h5 mb-0"><i class="bi bi-truck text-brand me-2"></i>Delivery &amp; payment</h2>
                        <div>
                            <div class="small text-muted">Delivery address</div>
                            <div class="fw-semibold">{{ $order['deliveryAddress'] }}</div>
                        </div>
                        <div>
                            <div class="small text-muted">Contact number</div>
                            <div class="fw-semibold">{{ $order['contactPhone'] }}</div>
                        </div>
                        <div>
                            <div class="small text-muted">Payment method</div>
                            <div class="fw-semibold">{{ $order['paymentMethod'] }}</div>
                        </div>
                        <div>
                            <div class="small text-muted mb-1">Payment status</div>
                            <x-status-badge :status="$order['paymentStatus']" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <a href="{{ route('orders.index') }}" class="btn btn-light mt-4"><i class="bi bi-arrow-left me-1"></i>All my orders</a>
    </div>
@endsection
