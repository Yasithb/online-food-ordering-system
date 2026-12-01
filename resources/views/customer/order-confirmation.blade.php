@extends('layouts.app')

@section('title', 'Order confirmed')

@section('content')
    <div class="container py-5" style="max-width: 760px">
        <div class="card">
            <div class="card-body p-4 p-md-5 text-center">
                <div class="success-check mb-3"><i class="bi bi-check-lg"></i></div>
                <h1 class="h2 mb-2">Thank you, {{ Str::before($order['customerName'], ' ') }}!</h1>
                <p class="text-muted mb-4">Your order has been received and sent to the kitchen.</p>

                <div class="bg-brand-soft rounded-4 p-4 mb-4">
                    <div class="small text-muted text-uppercase fw-semibold">Your order number</div>
                    <div class="order-number fs-2 fw-bold text-brand">{{ $order['orderNumber'] }}</div>
                    <div class="small text-muted">Placed on {{ \Carbon\Carbon::parse($order['orderDate'])->format('d M Y, h:i A') }}</div>
                </div>

                <div class="text-start">
                    <x-order-tracker :status="$order['orderStatus']" />
                </div>
            </div>

            <div class="card-body border-top p-4 p-md-5">
                <div class="row g-4 mb-4">
                    <div class="col-sm-6">
                        <div class="small text-muted mb-1"><i class="bi bi-geo-alt me-1"></i>Delivering to</div>
                        <div class="fw-semibold">{{ $order['deliveryAddress'] }}</div>
                        <div class="small text-muted">{{ $order['contactPhone'] }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div class="small text-muted mb-1"><i class="bi bi-wallet2 me-1"></i>Payment</div>
                        <div class="fw-semibold">{{ $order['paymentMethod'] }}</div>
                        <div class="small text-muted">Please keep {{ money($order['totalAmount']) }} ready.</div>
                    </div>
                </div>

                @include('partials.order-items')

                <div class="d-grid d-sm-flex gap-2 justify-content-center mt-4">
                    <a href="{{ route('orders.show', $order['id']) }}" class="btn btn-brand btn-lg"><i class="bi bi-geo me-1"></i>Track my order</a>
                    <a href="{{ route('menu.index') }}" class="btn btn-light btn-lg">Order more food</a>
                </div>
            </div>
        </div>
    </div>
@endsection
