<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('foodhub-theme') === 'light' ? 'light' : 'dark'; } catch { document.documentElement.dataset.theme = 'dark'; }</script>
    <title>@yield('title', 'Order food online') · {{ config('app.name') }}</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍛</text></svg>">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/material-icons/material-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100" data-theme="dark" data-login-url="{{ route('login') }}">

<nav class="navbar navbar-expand-lg sticky-top site-nav py-2">
    <div class="container">
        <a class="brand-mark" href="{{ route('home') }}">
            <span class="logo"><i class="bi bi-egg-fried"></i></span>
            <span>Food<span>Hub</span></span>
        </a>

        <div class="d-flex align-items-center gap-2 order-lg-3 ms-auto ms-lg-3">
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to light mode" title="Switch to light mode">
                <i class="bi bi-sun-fill" aria-hidden="true"></i><span class="visually-hidden">Switch to light mode</span>
            </button>
            @auth
                @if (auth()->user()->isCustomer())
                    <a href="{{ route('cart.index') }}" class="cart-button" aria-label="Shopping cart">
                        <i class="bi bi-bag"></i>
                        <span class="badge rounded-pill {{ session('cart_count', 0) < 1 ? 'd-none' : '' }}" data-cart-count>{{ session('cart_count', 0) }}</span>
                    </a>
                @endif
                <div class="dropdown">
                    <button class="btn btn-link p-0 d-flex align-items-center gap-2 text-decoration-none text-body dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="d-none d-md-inline fw-semibold">{{ Str::before(auth()->user()->name, ' ') }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end mt-2">
                        <li class="px-3 py-2 small text-muted">Signed in as<br><strong class="text-body">{{ auth()->user()->email }}</strong></li>
                        <li><hr class="dropdown-divider"></li>
                        @if (auth()->user()->isAdmin())
                            <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Admin dashboard</a></li>
                        @else
                            <li><a class="dropdown-item" href="{{ route('orders.index') }}"><i class="bi bi-receipt me-2"></i>My orders</a></li>
                            <li><a class="dropdown-item" href="{{ route('cart.index') }}"><i class="bi bi-bag me-2"></i>My cart</a></li>
                            <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>My profile</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline-brand btn-sm px-3">Sign in</a>
                <a href="{{ route('register') }}" class="btn btn-brand btn-sm px-3 d-none d-sm-inline-block">Sign up</a>
            @endauth

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#main-nav" aria-controls="main-nav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse order-lg-2" id="main-nav">
            <ul class="navbar-nav ms-lg-4 me-auto gap-lg-1 py-2 py-lg-0">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('menu.*') ? 'active' : '' }}" href="{{ route('menu.index') }}">Menu</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">Categories</a>
                    <ul class="dropdown-menu">
                        @forelse ($navCategories as $category)
                            <li><a class="dropdown-item" href="{{ route('menu.index', ['category' => $category['id']]) }}"><span class="dd-icon"><span class="mi">{{ food_icon($category['categoryName']) }}</span></span>{{ $category['categoryName'] }}</a></li>
                        @empty
                            <li><span class="dropdown-item-text text-muted">No categories yet</span></li>
                        @endforelse
                    </ul>
                </li>
                @auth
                    @if (auth()->user()->isCustomer())
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">My orders</a></li>
                    @endif
                @endauth
            </ul>
            @unless (request()->routeIs('home'))
                <form action="{{ route('menu.index') }}" method="GET" class="search-box my-2 my-lg-0" style="min-width: min(100%, 17rem)" data-suggest-url="{{ route('menu.suggest') }}" role="search">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" class="form-control" placeholder="Search for food…" value="{{ request()->routeIs('menu.index') ? request('q') : '' }}" autocomplete="off" maxlength="100" aria-label="Search food">
                    <div class="search-suggestions"></div>
                </form>
            @endunless
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    @yield('content')
</main>

<footer class="site-footer mt-5 pt-5 pb-4">
    <div class="container">
        <div class="row gy-4">
            <div class="col-lg-4">
                <a class="brand-mark text-white mb-3" href="{{ route('home') }}">
                    <span class="logo"><i class="bi bi-egg-fried"></i></span><span>Food<span>Hub</span></span>
                </a>
                <p class="small mb-0">Freshly cooked Sri Lankan favourites, burgers, pizza and more - ordered online and delivered hot to your door.</p>
            </div>
            <div class="col-6 col-lg-2">
                <h6>Explore</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('menu.index') }}">Full menu</a></li>
                    <li><a href="{{ route('home') }}#about">About us</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h6>Your account</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    @guest
                        <li><a href="{{ route('login') }}">Sign in</a></li>
                        <li><a href="{{ route('register') }}">Create an account</a></li>
                    @else
                        <li><a href="{{ auth()->user()->isAdmin() ? route('admin.orders.index') : route('orders.index') }}">Orders</a></li>
                        <li><a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('profile.show') }}">{{ auth()->user()->isAdmin() ? 'Dashboard' : 'Profile' }}</a></li>
                    @endguest
                </ul>
            </div>
            <div class="col-lg-3">
                <h6>Web service</h6>
                <ul class="list-unstyled small d-grid gap-2 mb-0">
                    @auth
                        @if (auth()->user()->isAdmin())
                            <li><a href="{{ route('soap.console') }}"><i class="bi bi-braces me-1"></i>SOAP console</a></li>
                            <li><a href="{{ route('soap.wsdl', ['wsdl' => '']) }}" target="_blank" rel="noopener"><i class="bi bi-file-earmark-code me-1"></i>WSDL document</a></li>
                        @endif
                    @endauth
                    <li><i class="bi bi-telephone me-1"></i><a href="tel:+94112345678">011 234 5678</a> · 10am - 10pm</li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <p class="small mb-0 text-center">&copy; {{ date('Y') }} FoodHub - Online Food Ordering System. Built with Laravel, MySQL and SOAP web services.</p>
    </div>
</footer>

@include('partials.feedback')

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/site.js') }}"></script>
@stack('scripts')
</body>
</html>
