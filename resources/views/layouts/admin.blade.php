<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>try { document.documentElement.dataset.theme = localStorage.getItem('foodhub-theme') === 'light' ? 'light' : 'dark'; } catch { document.documentElement.dataset.theme = 'dark'; }</script>
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }} Admin</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍛</text></svg>">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/material-icons/material-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
</head>
<body class="admin" data-theme="dark" data-login-url="{{ route('login') }}">

@php
    $adminNav = [
        ['admin.dashboard', 'admin.dashboard', 'bi-speedometer2', 'Dashboard'],
        ['admin.foods.index', 'admin.foods.*', 'bi-egg-fried', 'Food Management'],
        ['admin.categories.index', 'admin.categories.*', 'bi-tags', 'Category Management'],
        ['admin.orders.index', 'admin.orders.*', 'bi-receipt', 'Order Management'],
        ['admin.customers.index', 'admin.customers.*', 'bi-people', 'Customer Management'],
        ['admin.reports.index', 'admin.reports.*', 'bi-bar-chart-line', 'Reports'],
    ];
@endphp

<aside class="admin-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="admin-sidebar">
    <a class="brand-mark" href="{{ route('admin.dashboard') }}">
        <span class="logo"><i class="bi bi-egg-fried"></i></span>
        <span>Food<span>Hub</span> <small class="fw-normal opacity-50 fs-6">Admin</small></span>
    </a>

    <nav class="flex-grow-1 overflow-auto pb-3">
        <div class="section-label">Manage</div>
        @foreach ($adminNav as [$route, $pattern, $icon, $label])
            <a class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">
                <i class="bi {{ $icon }}"></i> {{ $label }}
            </a>
        @endforeach

        <div class="section-label">More</div>
        <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-shop"></i> View website</a>
        <a class="nav-link" href="{{ route('soap.console') }}" target="_blank" rel="noopener"><i class="bi bi-braces"></i> SOAP console</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="nav-link logout"><i class="bi bi-box-arrow-right"></i> Logout</button>
        </form>
    </nav>

    <div class="sidebar-user">
        <span class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <div class="min-w-0">
            <div class="text-white fw-semibold text-truncate">{{ auth()->user()->name }}</div>
            <small class="text-truncate d-block">{{ auth()->user()->email }}</small>
        </div>
    </div>
</aside>

<div class="admin-main">
    <header class="admin-topbar px-3 px-lg-4 py-3 d-flex align-items-center gap-3">
        <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#admin-sidebar" aria-controls="admin-sidebar" aria-label="Open menu">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div class="min-w-0">
            <h1 class="h4 mb-0 text-truncate">@yield('heading', 'Dashboard')</h1>
            <div class="small text-muted text-truncate">@yield('subheading')</div>
        </div>
        <div class="ms-auto d-flex align-items-center gap-2">
            @yield('actions')
            <div class="dropdown" id="order-notifications" data-url="{{ route('admin.notifications.orders') }}">
                <button class="notif-bell" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="New order notifications" title="New orders">
                    <i class="bi bi-bell-fill" aria-hidden="true"></i>
                    <span class="notif-badge d-none" data-notif-count>0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu">
                    <div class="notif-head">
                        <strong>New orders</strong>
                        <span class="small text-muted" data-notif-summary>Checking…</span>
                    </div>
                    <div class="notif-list" data-notif-list></div>
                    <a class="notif-foot" href="{{ route('admin.orders.index', ['status' => 'Pending']) }}">View all pending orders <i class="bi bi-arrow-right"></i></a>
                </div>
            </div>
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to light mode" title="Switch to light mode">
                <i class="bi bi-sun-fill" aria-hidden="true"></i><span class="visually-hidden">Switch to light mode</span>
            </button>
            <span class="badge text-bg-light border d-none d-md-inline-flex align-items-center gap-1 py-2">
                <i class="bi bi-shield-lock-fill text-brand"></i> Administrator
            </span>
        </div>
    </header>

    <main class="admin-content">
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <strong><i class="bi bi-exclamation-octagon me-1"></i>Please fix the following:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

@include('partials.feedback')
@include('partials.soap-inspector')

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>
<script src="{{ asset('js/site.js') }}"></script>
<script src="{{ asset('js/admin.js') }}"></script>
@stack('scripts')
</body>
</html>
