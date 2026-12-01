@extends('layouts.app')

@section('title', 'Delicious food, delivered fast')

@section('content')
    {{-- Hero --}}
    <section class="hero py-5">
        <div class="container py-lg-4">
            <div class="row align-items-center gy-5">
                <div class="col-lg-6">
                    <span class="chip mb-3"><i class="bi bi-lightning-charge-fill text-warning"></i> Hot &amp; fresh in about 30 minutes</span>
                    <h1 class="mb-3">Craving something <em>delicious?</em><br>We'll bring it to you.</h1>
                    <p class="lead text-muted mb-4">Kottu, biryani, burgers, pizza and sweet treats - cooked to order and delivered straight to your door.</p>

                    <form action="{{ route('menu.index') }}" method="GET" class="search-box mb-4" data-suggest-url="{{ route('menu.suggest') }}" role="search">
                        <i class="bi bi-search"></i>
                        <input type="search" name="q" class="form-control" placeholder="What would you like to eat?" autocomplete="off" maxlength="100" aria-label="Search food">
                        <button class="btn btn-brand" type="submit">Search</button>
                        <div class="search-suggestions"></div>
                    </form>

                    <div class="d-flex flex-wrap gap-3">
                        <div class="hero-stat"><strong>{{ $foodCount }}+</strong><small class="text-muted">dishes on the menu</small></div>
                        <div class="hero-stat"><strong>{{ count($categories) }}</strong><small class="text-muted">food categories</small></div>
                        <div class="hero-stat"><strong>LKR 0</strong><small class="text-muted">delivery fee</small></div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-plate" aria-hidden="true">
                        <div class="plate">🍛</div>
                        <span class="float">🍕</span><span class="float">🍔</span><span class="float">🥤</span><span class="float">🍰</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Categories --}}
    <section class="section pb-0" id="categories">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    <div class="eyebrow">Browse</div>
                    <h2 class="section-title">Food categories</h2>
                </div>
                <a href="{{ route('menu.index') }}" class="fw-semibold">Full menu <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach ($categories as $category)
                    <div class="col">
                        <a href="{{ route('menu.index', ['category' => $category['id']]) }}" class="category-tile">
                            <span class="emoji">{{ food_emoji($category['categoryName']) }}</span>
                            <span class="fw-bold d-block">{{ $category['categoryName'] }}</span>
                            <small>{{ $category['foodCount'] }} {{ Str::plural('item', $category['foodCount']) }}</small>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Popular --}}
    <section class="section pb-0">
        <div class="container">
            <div class="mb-4">
                <div class="eyebrow"><i class="bi bi-fire"></i> Customer favourites</div>
                <h2 class="section-title">Popular right now</h2>
                <p class="text-muted mb-0">The dishes our customers order the most.</p>
            </div>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                @foreach ($popular as $food)
                    <div class="col"><x-food-card :food="$food" /></div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="section pb-0">
            <div class="container">
                <div class="mb-4">
                    <div class="eyebrow"><i class="bi bi-stars"></i> Chef's picks</div>
                    <h2 class="section-title">Featured food</h2>
                    <p class="text-muted mb-0">Hand-picked dishes worth trying today.</p>
                </div>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
                    @foreach ($featured as $food)
                        <div class="col"><x-food-card :food="$food" /></div>
                    @endforeach
                </div>
                <div class="text-center mt-5">
                    <a href="{{ route('menu.index') }}" class="btn btn-brand btn-lg px-5">See the full menu</a>
                </div>
            </div>
        </section>
    @endif

    {{-- About --}}
    <section class="section pb-0" id="about">
        <div class="container">
            <div class="row gy-4 align-items-center">
                <div class="col-lg-5">
                    <div class="eyebrow">About FoodHub</div>
                    <h2 class="section-title mb-3">Good food, made simple.</h2>
                    <p class="text-muted">FoodHub is an online food ordering system: browse the menu, fill your cart, check out with cash on delivery and follow your order from the kitchen to your door.</p>
                    <p class="text-muted mb-0">Behind the scenes, every page you see talks to a <strong>SOAP web service</strong> that manages the menu, carts and orders in a MySQL database.
                        <a href="{{ route('soap.console') }}">See it in action <i class="bi bi-arrow-right"></i></a></p>
                </div>
                <div class="col-lg-7">
                    <div class="row g-3">
                        <div class="col-sm-6"><div class="feature-box"><div class="icon"><i class="bi bi-basket2"></i></div><h3 class="h6">Fresh ingredients</h3><p class="small text-muted mb-0">Every meal is cooked to order - nothing sits under a heat lamp.</p></div></div>
                        <div class="col-sm-6"><div class="feature-box"><div class="icon"><i class="bi bi-bicycle"></i></div><h3 class="h6">Fast delivery</h3><p class="small text-muted mb-0">Track your order live as it moves from pending to completed.</p></div></div>
                        <div class="col-sm-6"><div class="feature-box"><div class="icon"><i class="bi bi-cash-coin"></i></div><h3 class="h6">Cash on delivery</h3><p class="small text-muted mb-0">No card needed. Pay when your food arrives.</p></div></div>
                        <div class="col-sm-6"><div class="feature-box"><div class="icon"><i class="bi bi-shield-check"></i></div><h3 class="h6">Secure accounts</h3><p class="small text-muted mb-0">Hashed passwords and prices that are always calculated on the server.</p></div></div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
