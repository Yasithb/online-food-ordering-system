@extends('layouts.app')

@section('title', $keyword !== '' ? "Search: {$keyword}" : ($activeCategory['categoryName'] ?? 'Menu'))

@section('content')
    <div class="bg-brand-soft border-bottom py-4">
        <div class="container">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb small mb-2">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item {{ $activeCategory || $keyword !== '' ? '' : 'active' }}">
                        @if ($activeCategory || $keyword !== '')<a href="{{ route('menu.index') }}">Menu</a>@else Menu @endif
                    </li>
                    @if ($activeCategory)<li class="breadcrumb-item active">{{ $activeCategory['categoryName'] }}</li>@endif
                    @if ($keyword !== '')<li class="breadcrumb-item active">Search</li>@endif
                </ol>
            </nav>
            <h1 class="h2 mb-1">
                @if ($keyword !== '')
                    Results for “{{ $keyword }}”
                @else
                    @if ($activeCategory)<span class="page-icon"><span class="mi">{{ food_icon($activeCategory['categoryName']) }}</span></span>{{ $activeCategory['categoryName'] }}@else Our menu @endif
                @endif
            </h1>
            <p class="text-muted mb-0">
                @if ($keyword === '' && $activeCategory && $activeCategory['description'])
                    {{ $activeCategory['description'] }}
                @else
                    {{ $foods->total() }} {{ Str::plural('dish', $foods->total()) }} found
                    @if ($keyword !== '' && $activeCategory) in {{ $activeCategory['categoryName'] }} @endif
                @endif
            </p>
        </div>
    </div>

    <div class="container py-4">
        {{-- Category filter --}}
        <div class="chip-row mb-3">
            <a href="{{ route('menu.index', array_filter(['q' => $keyword, 'sort' => $sort !== 'recommended' ? $sort : null])) }}" class="chip chip-cat {{ $activeCategory ? '' : 'active' }}">
                <span class="chip-icon"><span class="mi">restaurant_menu</span></span>
                <span class="chip-label">All</span>
                <span class="chip-count">{{ collect($categories)->sum('foodCount') }}</span>
            </a>
            @foreach ($categories as $category)
                <a href="{{ route('menu.index', array_filter(['category' => $category['id'], 'q' => $keyword, 'sort' => $sort !== 'recommended' ? $sort : null])) }}"
                   class="chip chip-cat {{ ($activeCategory['id'] ?? null) === $category['id'] ? 'active' : '' }}">
                    <span class="chip-icon"><span class="mi">{{ food_icon($category['categoryName']) }}</span></span>
                    <span class="chip-label">{{ $category['categoryName'] }}</span>
                    <span class="chip-count">{{ $category['foodCount'] }}</span>
                </a>
            @endforeach
        </div>

        {{-- Search + sort --}}
        <form action="{{ route('menu.index') }}" method="GET" class="row g-2 align-items-center mb-4">
            @if ($activeCategory)<input type="hidden" name="category" value="{{ $activeCategory['id'] }}">@endif
            <div class="col-md">
                <div class="search-box" data-suggest-url="{{ route('menu.suggest') }}">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" value="{{ $keyword }}" class="form-control" placeholder="Search by food name…" autocomplete="off" maxlength="100" aria-label="Search food">
                    <div class="search-suggestions"></div>
                </div>
            </div>
            <div class="col-auto">
                <select name="sort" class="form-select" data-auto-submit aria-label="Sort by">
                    @foreach ($sorts as $value => $label)
                        <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-brand" type="submit"><i class="bi bi-search d-md-none"></i><span class="d-none d-md-inline">Search</span></button>
                @if ($keyword !== '' || $activeCategory || $sort !== 'recommended')
                    <a href="{{ route('menu.index') }}" class="btn btn-light" title="Clear filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>

        @if ($foods->isEmpty())
            <div class="empty-state card">
                <span class="emoji">🔍</span>
                <h2 class="h5 text-body">No food found</h2>
                <p>We couldn't find anything matching your search. Try a different name or category.</p>
                <div><a href="{{ route('menu.index') }}" class="btn btn-brand">Show the full menu</a></div>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-4">
                @foreach ($foods as $food)
                    <div class="col"><x-food-card :food="$food" /></div>
                @endforeach
            </div>
            <div class="mt-5 d-flex justify-content-center">{{ $foods->links() }}</div>
        @endif
    </div>
@endsection
