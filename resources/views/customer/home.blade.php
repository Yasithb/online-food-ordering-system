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
                    @php($heroFoods = collect($popular)->sortBy(fn ($f) => in_array($f['categoryName'], ['Desserts', 'Beverages'], true) ? 1 : 0)->values())
                    <div class="hero-visual" aria-hidden="true">
                        <div class="hero-blob"></div>
                        @if ($heroFoods->isNotEmpty())
                            <img class="hero-photo main" src="{{ food_image($heroFoods[0]['image']) }}" alt="">
                            @if ($heroFoods->count() > 1)<img class="hero-photo second" src="{{ food_image($heroFoods[1]['image']) }}" alt="">@endif
                            @if ($heroFoods->count() > 2)<img class="hero-photo third" src="{{ food_image($heroFoods[2]['image']) }}" alt="">@endif
                        @endif
                        <div class="hero-card hc-time"><span class="ico"><i class="bi bi-stopwatch-fill"></i></span><div><strong>~30 min</strong><small>Delivery time</small></div></div>
                        <div class="hero-card hc-rating"><span class="ico star"><i class="bi bi-star-fill"></i></span><div><strong>4.8 / 5</strong><small>Loved by foodies</small></div></div>
                        @if ($heroFoods->isNotEmpty())
                            <div class="hero-card hc-dish"><strong>{{ $heroFoods[0]['name'] }}</strong><small>{{ money($heroFoods[0]['price']) }} · Most ordered</small></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Today's deal --}}
    @if ($popular->isNotEmpty())
        @php($deal = $popular[0])
        <section class="deal-section py-4">
            <div class="container">
                <div class="deal-banner">
                    <div class="deal-glow deal-glow-one"></div>
                    <div class="deal-glow deal-glow-two"></div>
                    <div class="row align-items-center g-4 position-relative">
                        <div class="col-lg-7">
                            <span class="deal-label"><i class="bi bi-lightning-charge-fill"></i> Today's special</span>
                            <h2>{{ $deal['name'] }} <span>20% off</span></h2>
                            <p>Freshly made and delivered hot. Save on today's most-loved order before the deal ends.</p>
                            <div class="deal-actions">
                                <a href="{{ route('menu.show', $deal['id']) }}" class="btn btn-light fw-bold px-4">Get the deal <i class="bi bi-arrow-right ms-1"></i></a>
                                <div class="deal-countdown" data-deal-countdown aria-label="Time remaining for today's deal">
                                    <span><strong data-countdown-hours>00</strong><small>Hours</small></span>
                                    <b>:</b>
                                    <span><strong data-countdown-minutes>00</strong><small>Mins</small></span>
                                    <b>:</b>
                                    <span><strong data-countdown-seconds>00</strong><small>Secs</small></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="deal-visual">
                                <span class="deal-badge">SAVE<br><strong>20%</strong></span>
                                <img src="{{ food_image($deal['image']) }}" alt="{{ $deal['name'] }}">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Categories --}}
    <section class="section pb-0" id="categories">
        <div class="container">
            <div class="d-flex justify-content-between align-items-end mb-4">
                <div>
                    
                    <h2 class="section-title">Food categories</h2>
                </div>
                <a href="{{ route('menu.index') }}" class="fw-semibold">Full menu <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
                @foreach ($categories as $category)
                    <div class="col">
                        <a href="{{ route('menu.index', ['category' => $category['id']]) }}" class="category-tile">
                            <span class="emoji"><span class="mi">{{ food_icon($category['categoryName']) }}</span></span>
                            <span class="fw-bold d-block">{{ $category['categoryName'] }}</span>
                            <small>{{ $category['foodCount'] }} {{ Str::plural('item', $category['foodCount']) }}</small>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="section pb-0">
        <div class="container">
            <div class="text-center mb-5">
                
                <h2 class="section-title">How it works</h2>
                <p class="text-muted mb-0">From craving to doorstep in three easy steps.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4"><div class="step-card"><span class="step-no">1</span><div class="icon"><i class="bi bi-search-heart"></i></div><h3 class="h5">Pick your favourites</h3><p class="text-muted mb-0">Browse the menu by category or search for the dish you are craving.</p></div></div>
                <div class="col-md-4"><div class="step-card"><span class="step-no">2</span><div class="icon"><i class="bi bi-bag-check"></i></div><h3 class="h5">Place your order</h3><p class="text-muted mb-0">Add to cart, enter your delivery details and pay cash on delivery.</p></div></div>
                <div class="col-md-4"><div class="step-card"><span class="step-no">3</span><div class="icon"><i class="bi bi-bicycle"></i></div><h3 class="h5">Enjoy it hot</h3><p class="text-muted mb-0">Follow your order from the kitchen to your door and dig in.</p></div></div>
            </div>
        </div>
    </section>

    {{-- Popular --}}
    <section class="section pb-0">
        <div class="container">
            <div class="mb-4">
                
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

    {{-- Call to action --}}
    <section class="section pb-0">
        <div class="container">
            <div class="cta-banner">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <h2>Hungry already?</h2>
                        <p class="mb-0">Explore {{ $foodCount }}+ dishes and get your order on its way in minutes. Delivery is always free.</p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="{{ route('menu.index') }}" class="btn btn-light btn-lg px-4 fw-bold text-brand">Order now <i class="bi bi-arrow-right"></i></a>
                        @guest<a href="{{ route('register') }}" class="btn btn-outline-light btn-lg px-4 ms-1">Sign up</a>@endguest
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- About --}}
    <section class="section" id="about">
        <div class="container">
            <div class="row gy-4 align-items-center">
                <div class="col-lg-5">
                    <div class="eyebrow">About FoodHub</div>
                    <h2 class="section-title mb-3">Good food, made simple.</h2>
                    <p class="text-muted">FoodHub is an online food ordering system: browse the menu, fill your cart, check out with cash on delivery and follow your order from the kitchen to your door.</p>
                    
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
