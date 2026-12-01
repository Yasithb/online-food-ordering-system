@props(['status'])

<span {{ $attributes->class(['badge rounded-pill', 'text-bg-'.status_color($status)]) }}>
    <i class="bi {{ status_icon($status) }} me-1"></i>{{ $status }}
</span>
