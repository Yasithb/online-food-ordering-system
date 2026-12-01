@extends('layouts.app')

@section('title', 'My orders')

@section('content')
    <div class="container py-4" style="max-width: 900px">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="h2 mb-0">My orders</h1>
                <p class="text-muted mb-0">
                    {{ $orders->total() }} {{ Str::plural('order', $orders->total()) }}
                    @if ($activeCount) · <span class="text-brand fw-semibold">{{ $activeCount }} in progress</span> @endif
                </p>
            </div>
            <a href="{{ route('menu.index') }}" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i>New order</a>
        </div>

        @if ($orders->isEmpty())
            <div class="card empty-state">
                <span class="emoji">🧾</span>
                <h2 class="h5 text-body">No orders yet</h2>
                <p>When you place an order it will appear here so you can track it.</p>
                <div><a href="{{ route('menu.index') }}" class="btn btn-brand btn-lg">Browse the menu</a></div>
            </div>
        @else
            <div class="d-grid gap-3">
                @foreach ($orders as $order)
                    <a href="{{ route('orders.show', $order['id']) }}" class="card food-card text-body">
                        <div class="card-body d-flex flex-wrap align-items-center gap-3 p-3 p-md-4">
                            <div class="feature-box p-0 border-0 bg-transparent" style="height: auto">
                                <div class="icon mb-0 text-{{ status_color($order['orderStatus']) }}"><i class="bi {{ status_icon($order['orderStatus']) }}"></i></div>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="order-number fw-bold">{{ $order['orderNumber'] }}</div>
                                <div class="small text-muted">
                                    {{ \Carbon\Carbon::parse($order['orderDate'])->format('d M Y, h:i A') }}
                                    · {{ $order['itemCount'] }} {{ Str::plural('item', $order['itemCount']) }}
                                </div>
                            </div>
                            <x-status-badge :status="$order['orderStatus']" />
                            <div class="text-end" style="min-width: 7.5rem">
                                <div class="price">{{ money($order['totalAmount']) }}</div>
                                <small class="text-muted">{{ $order['paymentMethod'] }}</small>
                            </div>
                            <i class="bi bi-chevron-right text-muted d-none d-md-block"></i>
                        </div>
                    </a>
                @endforeach
            </div>
            <div class="mt-4 d-flex justify-content-center">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
