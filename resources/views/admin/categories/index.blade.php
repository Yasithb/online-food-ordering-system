@extends('layouts.admin')

@section('title', 'Category Management')
@section('heading', 'Category Management')
@section('subheading', count($categories).' '.Str::plural('category', count($categories)))

@section('content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Category</th><th class="text-center">Food items</th><th class="text-end">Actions</th></tr></thead>
                        <tbody>
                            @forelse ($categories as $category)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <span class="rank fs-5" style="width: 2.6rem; height: 2.6rem"><span class="mi">{{ food_icon($category['categoryName']) }}</span></span>
                                            <div class="min-w-0">
                                                <div class="fw-semibold">{{ $category['categoryName'] }}</div>
                                                <div class="small text-muted">{{ $category['description'] ?: 'No description' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.foods.index', ['category' => $category['id']]) }}" class="badge rounded-pill text-bg-light border">{{ $category['foodCount'] }}</a>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-light" title="Edit" data-bs-toggle="modal" data-bs-target="#category-modal"
                                                data-action="{{ route('admin.categories.update', $category['id']) }}"
                                                data-name="{{ $category['categoryName'] }}" data-description="{{ $category['description'] }}">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        @if ($category['foodCount'] > 0)
                                            <span class="d-inline-block" tabindex="0" title="Move or delete its {{ $category['foodCount'] }} food item(s) first">
                                                <button class="btn btn-sm btn-light text-muted" disabled><i class="bi bi-trash3"></i></button>
                                            </span>
                                        @else
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category['id']) }}" class="d-inline"
                                                  data-confirm="Delete the category &quot;{{ $category['categoryName'] }}&quot;?" data-confirm-button="Yes, delete it">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-light text-danger" title="Delete"><i class="bi bi-trash3"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><div class="empty-state py-5"><span class="emoji">🏷️</span>No categories yet. Add your first one.</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <p class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>A category can only be deleted when it has no food items, so the menu never ends up with orphaned food.</p>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header-clean"><h2><i class="bi bi-plus-circle text-brand me-2"></i>Add category</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.categories.store') }}" data-loading>
                        @csrf
                        <div class="mb-3">
                            <label for="category_name" class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" id="category_name" name="category_name" class="form-control" maxlength="100" required value="{{ old('category_name') }}" placeholder="e.g. Noodles">
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3" maxlength="1000" placeholder="Short description shown on the menu">{{ old('description') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-brand w-100">Add category</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit dialog (filled in by admin.js from the clicked row) --}}
    <div class="modal fade" id="category-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content border-0 rounded-4" data-loading>
                @csrf @method('PUT')
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title">Edit category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="edit_category_name">Name <span class="text-danger">*</span></label>
                        <input type="text" id="edit_category_name" name="category_name" class="form-control" maxlength="100" required>
                    </div>
                    <div>
                        <label class="form-label" for="edit_description">Description</label>
                        <textarea id="edit_description" name="description" class="form-control" rows="3" maxlength="1000"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand">Save changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection
