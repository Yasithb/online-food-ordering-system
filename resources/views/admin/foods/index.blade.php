@extends('layouts.admin')

@section('title', 'Food Management')
@section('heading', 'Food Management')
@section('subheading', $foods->total().' food '.Str::plural('item', $foods->total()).' found')

@section('actions')
    <a href="{{ route('admin.foods.create') }}" class="btn btn-brand"><i class="bi bi-plus-lg me-1"></i><span class="d-none d-sm-inline">Add food</span></a>
@endsection

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.foods.index') }}" class="row g-2 align-items-end">
                <div class="col-md">
                    <label for="q" class="form-label">Search</label>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Food name…">
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="category" class="form-label">Category</label>
                    <select id="category" name="category" class="form-select" data-auto-submit>
                        <option value="">All categories</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category['id'] }}" @selected($filters['category'] === $category['id'])>{{ $category['categoryName'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label for="availability" class="form-label">Availability</label>
                    <select id="availability" name="availability" class="form-select" data-auto-submit>
                        <option value="">Any</option>
                        <option value="1" @selected($filters['availability'] === '1')>Available</option>
                        <option value="0" @selected($filters['availability'] === '0')>Unavailable</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-brand"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('admin.foods.index') }}" class="btn btn-light">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Food</th><th>Category</th><th class="text-end">Price</th><th class="text-center">Sold</th><th>Availability</th><th class="text-end">Actions</th></tr>
                </thead>
                <tbody>
                    @forelse ($foods as $food)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="thumb-sm thumb-xs"><x-food-image :path="$food['image']" :name="$food['name']" :hint="$food['categoryName']" /></div>
                                    <div class="min-w-0">
                                        <div class="fw-semibold">{{ $food['name'] }}</div>
                                        <div class="small text-muted text-truncate" style="max-width: 22rem">{{ $food['description'] }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $food['categoryName'] ?? '—' }}</td>
                            <td class="text-end fw-semibold text-nowrap">{{ money($food['price']) }}</td>
                            <td class="text-center">{{ $food['totalSold'] }}</td>
                            <td>
                                <div class="form-check form-switch mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="availability-{{ $food['id'] }}"
                                           data-availability-url="{{ route('admin.foods.availability', $food['id']) }}" @checked($food['availability'])>
                                    <label class="form-check-label small fw-semibold {{ $food['availability'] ? 'text-success' : 'text-muted' }}" for="availability-{{ $food['id'] }}">
                                        {{ $food['availability'] ? 'Available' : 'Unavailable' }}
                                    </label>
                                </div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('menu.show', $food['id']) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="View on website"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('admin.foods.edit', $food['id']) }}" class="btn btn-sm btn-light" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('admin.foods.destroy', $food['id']) }}" class="d-inline"
                                      data-confirm="Remove &quot;{{ $food['name'] }}&quot; from the menu? Past orders will keep their details." data-confirm-button="Yes, remove it">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light text-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="empty-state py-5"><span class="emoji">🍽️</span>No food items match your filters.</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($foods->hasPages())
            <div class="card-body border-top d-flex justify-content-center pb-1">{{ $foods->links() }}</div>
        @endif
    </div>
@endsection
