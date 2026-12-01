{{-- Line items and totals of an order. Expects $order (from the SOAP operation getOrderDetails). --}}
<div class="d-grid gap-3">
    @foreach ($order['items'] as $item)
        <div class="d-flex gap-3 align-items-center">
            <div class="thumb-sm thumb-xs"><x-food-image :path="$item['image']" :name="$item['name']" /></div>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-truncate">{{ $item['name'] }}</div>
                <small class="text-muted">{{ $item['quantity'] }} × {{ money($item['unitPrice']) }}</small>
            </div>
            <span class="fw-semibold text-nowrap">{{ money($item['subtotal']) }}</span>
        </div>
    @endforeach
</div>
<hr>
<div class="summary-line"><span class="text-muted">Subtotal ({{ $order['itemCount'] }} items)</span><span>{{ money($order['totalAmount']) }}</span></div>
<div class="summary-line"><span class="text-muted">Delivery</span><span class="text-success fw-semibold">Free</span></div>
<div class="summary-line summary-total border-top mt-2 pt-3"><span>Total</span><span class="text-brand">{{ money($order['totalAmount']) }}</span></div>
