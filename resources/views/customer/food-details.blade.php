@extends('layouts.app')

@section('title', $food['name'])

@section('content')
    <div class="container py-4">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb small">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('menu.index') }}">Menu</a></li>
                @if ($food['categoryId'])
                    <li class="breadcrumb-item"><a href="{{ route('menu.index', ['category' => $food['categoryId']]) }}">{{ $food['categoryName'] }}</a></li>
                @endif
                <li class="breadcrumb-item active">{{ $food['name'] }}</li>
            </ol>
        </nav>

        <div class="row g-5 align-items-start">
            <div class="col-lg-6">
                <div class="detail-media">
                    <x-food-image :path="$food['image']" :name="$food['name']" :hint="$food['categoryName']" />
                </div>
            </div>
            <div class="col-lg-6">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    @if ($food['categoryName'])
                        <a href="{{ route('menu.index', ['category' => $food['categoryId']]) }}" class="chip"><span class="mi">{{ food_icon($food['categoryName']) }}</span> {{ $food['categoryName'] }}</a>
                    @endif
                    <span class="badge rounded-pill align-self-center {{ $food['availability'] ? 'text-bg-success' : 'text-bg-secondary' }} px-3 py-2">
                        <i class="bi {{ $food['availability'] ? 'bi-check-circle' : 'bi-slash-circle' }} me-1"></i>{{ $food['availability'] ? 'Available now' : 'Currently unavailable' }}
                    </span>
                    @if ($food['totalSold'] > 0)
                        <span class="badge rounded-pill align-self-center text-bg-light border px-3 py-2"><i class="bi bi-fire text-danger me-1"></i>{{ $food['totalSold'] }} sold</span>
                    @endif
                </div>

                <h1 class="display-6 fw-bold mb-2">{{ $food['name'] }}</h1>
                <div class="price fs-2 mb-3">{{ money($food['price']) }}</div>
                <p class="text-muted fs-5 mb-4">{{ $food['description'] ?: 'A customer favourite, freshly prepared when you order.' }}</p>

                @if ($food['availability'])
                    <form method="POST" action="{{ route('cart.store') }}" data-add-to-cart class="card card-body">
                        @csrf
                        <input type="hidden" name="food_id" value="{{ $food['id'] }}">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div>
                                <label for="quantity" class="form-label d-block mb-1">Quantity</label>
                                <div class="qty qty-lg">
                                    <button type="button" data-qty-step="-1" aria-label="Decrease quantity">−</button>
                                    <input type="number" id="quantity" name="quantity" value="1" min="1" max="50" inputmode="numeric">
                                    <button type="button" data-qty-step="1" aria-label="Increase quantity">+</button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-brand btn-lg flex-grow-1 align-self-end">
                                <i class="bi bi-bag-plus me-1"></i> Add to cart
                            </button>
                        </div>
                    </form>
                @else
                    <div class="alert alert-secondary d-flex gap-3 align-items-center">
                        <i class="bi bi-clock-history fs-3"></i>
                        <div><strong>Not available right now.</strong><br>This dish is temporarily off the menu. Please check back soon.</div>
                    </div>
                @endif

                <ul class="list-unstyled d-grid gap-2 text-muted small mt-4 mb-0">
                    <li><i class="bi bi-bicycle text-brand me-2"></i>Free delivery · about 30 - 45 minutes</li>
                    <li><i class="bi bi-cash-coin text-brand me-2"></i>Pay with cash on delivery</li>
                    <li><i class="bi bi-fire text-brand me-2"></i>Cooked fresh after you order</li>
                </ul>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-5 pt-4">
                <h2 class="section-title mb-4">You may also like</h2>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                    @foreach ($related as $item)
                        <div class="col"><x-food-card :food="$item" /></div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
