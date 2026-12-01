@extends('layouts.admin')

@section('title', $food ? 'Edit '.$food['name'] : 'Add food')
@section('heading', $food ? 'Edit food item' : 'Add food item')
@section('subheading', $food ? $food['name'] : 'Create a new item for the menu')

@section('actions')
    <a href="{{ route('admin.foods.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Back</a>
@endsection

@section('content')
    <form method="POST" action="{{ $food ? route('admin.foods.update', $food['id']) : route('admin.foods.store') }}" enctype="multipart/form-data" data-loading novalidate>
        @csrf
        @if ($food) @method('PUT') @endif

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-body p-4">
                        <div class="mb-3">
                            <label for="name" class="form-label">Food name <span class="text-danger">*</span></label>
                            <input type="text" id="name" name="name" maxlength="150" required
                                   class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $food['name'] ?? '') }}" placeholder="e.g. Chicken Kottu">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                    <option value="">Choose a category…</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category['id'] }}" @selected((int) old('category_id', $food['categoryId'] ?? 0) === $category['id'])>{{ $category['categoryName'] }}</option>
                                    @endforeach
                                </select>
                                @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="price" class="form-label">Price (LKR) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">LKR</span>
                                    <input type="number" id="price" name="price" min="0" step="0.01" required
                                           class="form-control @error('price') is-invalid @enderror" value="{{ old('price', isset($food) ? number_format($food['price'], 2, '.', '') : '') }}" placeholder="0.00">
                                    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="4" maxlength="2000"
                                      class="form-control @error('description') is-invalid @enderror" placeholder="What makes this dish special?">{{ old('description', $food['description'] ?? '') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="form-check form-switch">
                            <input type="hidden" name="availability" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="availability" name="availability" value="1" @checked(old('availability', $food['availability'] ?? true))>
                            <label class="form-check-label fw-semibold" for="availability">Available for ordering</label>
                            <div class="form-text">Unavailable items stay visible on the menu but cannot be added to a cart.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body p-4">
                        <label for="image" class="form-label">Food image</label>
                        <div class="image-preview mb-3" id="image-preview">
                            @if ($food)
                                <x-food-image :path="$food['image']" :name="$food['name']" :hint="$food['categoryName']" />
                            @else
                                <div><i class="bi bi-image fs-1 d-block"></i><small>No image selected</small></div>
                            @endif
                        </div>
                        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" data-preview="#image-preview"
                               class="form-control @error('image') is-invalid @enderror">
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">JPG, PNG or WebP, up to 2 MB. {{ $food ? 'Leave empty to keep the current image.' : '' }}</div>
                    </div>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-brand btn-lg"><i class="bi bi-check2 me-1"></i>{{ $food ? 'Save changes' : 'Add to menu' }}</button>
                    <a href="{{ route('admin.foods.index') }}" class="btn btn-light">Cancel</a>
                </div>
            </div>
        </div>
    </form>
@endsection
