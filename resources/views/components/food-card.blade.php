@props(['food'])

<article class="card food-card h-100 {{ $food['availability'] ? '' : 'is-unavailable' }}">
    <a href="{{ route('menu.show', $food['id']) }}" class="food-media" aria-label="View {{ $food['name'] }}">
        <x-food-image :path="$food['image']" :name="$food['name']" :hint="$food['categoryName']" />
        <span class="badge badge-availability {{ $food['availability'] ? 'text-bg-success' : 'text-bg-secondary' }}">
            {{ $food['availability'] ? 'Available' : 'Unavailable' }}
        </span>
        @if ($food['totalSold'] >= 4)
            <span class="badge badge-popular"><i class="bi bi-fire text-warning"></i> Popular</span>
        @endif
    </a>
    <div class="card-body d-flex flex-column">
        <div class="small text-uppercase text-muted fw-semibold mb-1" style="letter-spacing: .05em; font-size: .7rem">{{ $food['categoryName'] ?? 'Uncategorised' }}</div>
        <h3 class="card-title h6 mb-1"><a href="{{ route('menu.show', $food['id']) }}">{{ $food['name'] }}</a></h3>
        <p class="card-text small text-muted line-clamp-2 mb-3">{{ $food['description'] }}</p>
        <div class="mt-auto d-flex align-items-center justify-content-between gap-2">
            <span class="price">{{ money($food['price']) }}</span>
            <div class="d-flex gap-1">
                <a href="{{ route('menu.show', $food['id']) }}" class="btn btn-sm btn-light" title="View details" aria-label="View details"><i class="bi bi-eye"></i></a>
                <form method="POST" action="{{ route('cart.store') }}" data-add-to-cart>
                    @csrf
                    <input type="hidden" name="food_id" value="{{ $food['id'] }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn btn-sm btn-brand" @disabled(! $food['availability']) title="{{ $food['availability'] ? 'Add to cart' : 'Currently unavailable' }}">
                        <i class="bi bi-bag-plus"></i> Add
                    </button>
                </form>
            </div>
        </div>
    </div>
</article>
