@extends('layouts.admin')

@section('title', 'Order Management')
@section('heading', 'Order Management')
@section('subheading', $orders->total().' '.Str::plural('order', $orders->total()).' · '.money($total).' (excluding cancelled)')

@section('content')
    {{-- Quick status filter --}}
    <div class="chip-row mb-3">
        <a href="{{ route('admin.orders.index', Arr::except($filters, 'status')) }}" class="chip {{ empty($filters['status']) ? 'active' : '' }}">All</a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.orders.index', ['status' => $status] + $filters) }}" class="chip {{ ($filters['status'] ?? null) === $status ? 'active' : '' }}">
                <i class="bi {{ status_icon($status) }}"></i> {{ $status }}
            </a>
        @endforeach
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-end">
                @if (! empty($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
                <div class="col-md">
                    <label for="q" class="form-label">Search</label>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Order number or customer name…">
                </div>
                <div class="col-6 col-md-auto">
                    <label for="date_from" class="form-label">From</label>
                    <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
                </div>
                <div class="col-6 col-md-auto">
                    <label for="date_to" class="form-label">To</label>
                    <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
                </div>
                <div class="col-auto">
                    <button class="btn btn-brand"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Order number</th><th>Customer</th><th>Order date</th><th class="text-end">Total</th><th>Payment</th><th>Status</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php($next = \App\Enums\OrderStatus::from($order['orderStatus'])->allowedTransitions())
                        <tr>
                            <td>
                                <a href="{{ route('admin.orders.show', $order['id']) }}" class="order-number fw-semibold">{{ $order['orderNumber'] }}</a>
                                <div class="small text-muted">{{ $order['itemCount'] }} {{ Str::plural('item', $order['itemCount']) }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $order['customerName'] }}</div>
                                <div class="small text-muted">{{ $order['contactPhone'] }}</div>
                            </td>
                            <td class="text-nowrap">
                                {{ \Carbon\Carbon::parse($order['orderDate'])->format('d M Y') }}
                                <div class="small text-muted">{{ \Carbon\Carbon::parse($order['orderDate'])->format('h:i A') }}</div>
                            </td>
                            <td class="text-end fw-semibold text-nowrap">{{ money($order['totalAmount']) }}</td>
                            <td>
                                <div class="small">{{ $order['paymentMethod'] }}</div>
                                <x-status-badge :status="$order['paymentStatus']" />
                            </td>
                            <td><x-status-badge :status="$order['orderStatus']" /></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.orders.show', $order['id']) }}" class="btn btn-sm btn-light" title="View details"><i class="bi bi-eye"></i></a>
                                @if ($next)
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-sm btn-brand dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Update</button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><h6 class="dropdown-header">Move order to…</h6></li>
                                            @foreach ($next as $status)
                                                <li>
                                                    <form method="POST" action="{{ route('admin.orders.status', $order['id']) }}"
                                                          @if ($status->value === 'Cancelled') data-confirm="Cancel order {{ $order['orderNumber'] }}? This cannot be undone." data-confirm-button="Yes, cancel order" @endif>
                                                        @csrf @method('PATCH')
                                                        <input type="hidden" name="status" value="{{ $status->value }}">
                                                        <button class="dropdown-item {{ $status->value === 'Cancelled' ? 'text-danger' : '' }}">
                                                            <i class="bi {{ status_icon($status->value) }} me-2"></i>{{ $status->value }}
                                                        </button>
                                                    </form>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><div class="empty-state py-5"><span class="emoji">🧾</span>No orders match your filters.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="card-body border-top d-flex justify-content-center pb-1">{{ $orders->links() }}</div>
        @endif
    </div>
@endsection
