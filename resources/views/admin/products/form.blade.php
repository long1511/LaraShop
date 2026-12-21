@extends('layouts.app')

@section('title', $product->exists ? 'Sửa sản phẩm' : 'Thêm sản phẩm')

@section('content')
<h1 class="mb">{{ $product->exists ? 'Sửa: '.$product->name : 'Thêm sản phẩm' }}</h1>

<form class="card" method="post" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" style="max-width: 820px">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="grid-2">
        <div class="field">
            <label for="name">Tên sản phẩm</label>
            <input class="input" id="name" name="name" value="{{ old('name', $product->name) }}" required>
            @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="category_id">Danh mục</label>
            <select class="input" id="category_id" name="category_id" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) old('category_id', $product->category_id) === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="sku">SKU</label>
            <input class="input" id="sku" name="sku" value="{{ old('sku', $product->sku) }}" required>
            @error('sku')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="slug">Slug (để trống để tự tạo)</label>
            <input class="input" id="slug" name="slug" value="{{ old('slug', $product->slug) }}">
            @error('slug')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="price">Giá bán (₫)</label>
            <input class="input" id="price" type="number" name="price" min="1000" step="1000" value="{{ old('price', $product->price) }}" required>
            @error('price')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="compare_at_price">Giá gốc (₫, không bắt buộc)</label>
            <input class="input" id="compare_at_price" type="number" name="compare_at_price" min="0" step="1000" value="{{ old('compare_at_price', $product->compare_at_price) }}">
            @error('compare_at_price')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="stock">Tồn kho</label>
            <input class="input" id="stock" type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}" required>
            @error('stock')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="image_url">Ảnh (URL)</label>
            <input class="input" id="image_url" type="url" name="image_url" value="{{ old('image_url', $product->image_url) }}">
            @error('image_url')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="field">
        <label for="description">Mô tả</label>
        <textarea class="input" id="description" name="description" rows="5">{{ old('description', $product->description) }}</textarea>
    </div>
    <input type="hidden" name="is_active" value="0">
    <label style="font-weight:500"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Đang bán</label>

    <div class="mt">
        <button class="btn btn-primary" type="submit">Lưu</button>
        <a class="btn btn-outline" href="{{ route('admin.products.index') }}">Hủy</a>
    </div>
</form>
@endsection
