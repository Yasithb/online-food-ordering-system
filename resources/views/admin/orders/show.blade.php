@extends('layouts.admin')

@section('title', 'Order '.$order['orderNumber'])
@section('heading', 'Order '.$order['orderNumber'])
@section('subheading', 'Placed '.\Carbon\Carbon::parse($order['orderDate'])->format('d M Y \a\t h:i A'))

@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>All orders</a>
@endsection

@section('content')
    <div class="card mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h5 mb-0"><i class="bi bi-geo text-brand me-2"></i>Order progress</h2>
                <x-status-badge :status="$order['orderStatus']" class="fs-6 px-3 py-2" />
            </div>
            <x-order-tracker :status="$order['orderStatus']" />

            <div class="border-top mt-3 pt-3 d-flex flex-wrap align-items-center gap-2">
                @if ($nextStatuses)
                    <span class="fw-semibold me-2">Update status:</span>
                    @foreach ($nextStatuses as $status)
                        <form method="POST" action="{{ route('admin.orders.status', $order['id']) }}" data-loading
                              @if ($status === 'Cancelled') data-confirm="Cancel order {{ $order['orderNumber'] }}? This cannot be undone." data-confirm-button="Yes, cancel order" @endif>
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $status }}">
                            <button class="btn {{ $status === 'Cancelled' ? 'btn-outline-danger' : 'btn-brand' }}">
                                <i class="bi {{ status_icon($status) }} me-1"></i>Mark as {{ $status }}
                            </button>
                        </form>
                    @endforeach
                @else
                    <span class="text-muted"><i class="bi bi-lock me-1"></i>This order is closed - its status can no longer be changed.</span>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header-clean"><h2><i class="bi bi-bag-check text-brand me-2"></i>Order items</h2></div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Food item</th><th class="text-center">Qty</th><th class="text-end">Unit price</th><th class="text-end">Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($order['items'] as $item)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="thumb-sm thumb-xs"><x-food-image :path="$item['image']" :name="$item['name']" /></div>
                                            <span class="fw-semibold">{{ $item['name'] }}</span>
                                        </div>
                                    </td>
                                    <td class="text-center">{{ $item['quantity'] }}</td>
                                    <td class="text-end text-nowrap">{{ money($item['unitPrice']) }}</td>
                                    <td class="text-end fw-semibold text-nowrap">{{ money($item['subtotal']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-end text-muted">Delivery</td><td class="text-end text-success fw-semibold">Free</td></tr>
                            <tr><td colspan="3" class="text-end fw-bold fs-5">Total</td><td class="text-end fw-bold fs-5 text-brand text-nowrap">{{ money($order['totalAmount']) }}</td></tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-4">
                <div class="card-header-clean"><h2><i class="bi bi-person text-brand me-2"></i>Customer</h2></div>
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="avatar" style="width: 3rem; height: 3rem; font-size: 1.2rem">{{ strtoupper(mb_substr($order['customerName'], 0, 1)) }}</span>
                    <div class="min-w-0">
                        <div class="fw-bold">{{ $order['customerName'] }}</div>
                        <a href="mailto:{{ $order['customerEmail'] }}" class="small d-block text-truncate">{{ $order['customerEmail'] }}</a>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header-clean"><h2><i class="bi bi-truck text-brand me-2"></i>Delivery &amp; payment</h2></div>
                <div class="card-body d-grid gap-3">
                    <div>
                        <div class="small text-muted">Delivery address</div>
                        <div class="fw-semibold">{{ $order['deliveryAddress'] }}</div>
                    </div>
                    <div>
                        <div class="small text-muted">Contact number</div>
                        <a href="tel:{{ $order['contactPhone'] }}" class="fw-semibold">{{ $order['contactPhone'] }}</a>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted">Payment method</div>
                            <div class="fw-semibold">{{ $order['paymentMethod'] }}</div>
                        </div>
                        <x-status-badge :status="$order['paymentStatus']" />
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
