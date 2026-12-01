@props(['status'])

@php
    $steps = \App\Enums\OrderStatus::progression();
    $labels = ['Pending' => 'Order placed', 'Confirmed' => 'Confirmed', 'Preparing' => 'Preparing', 'Ready' => 'Ready', 'Completed' => 'Completed'];
    $position = array_search($status, $steps, true);
@endphp

@if ($status === 'Cancelled')
    <div class="alert alert-danger d-flex align-items-center gap-3 mb-0">
        <i class="bi bi-x-circle-fill fs-3"></i>
        <div><strong>This order was cancelled.</strong><br><span class="small">No payment is due for a cancelled order.</span></div>
    </div>
@else
    <div class="tracker" aria-label="Order progress">
        <div class="tracker-fill" style="width: {{ $position * 20 }}%"></div>
        @foreach ($steps as $index => $step)
            <div class="tracker-step {{ $index < $position || $status === 'Completed' ? 'done' : ($index === $position ? 'current' : '') }}">
                <div class="dot"><i class="bi {{ $index < $position || $status === 'Completed' ? 'bi-check-lg' : status_icon($step) }}"></i></div>
                {{ $labels[$step] }}
            </div>
        @endforeach
    </div>
@endif
