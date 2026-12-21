@extends('layouts.app')

@section('title', 'Sản phẩm')

@section('content')
<div class="toolbar">
    <h1>Sản phẩm</h1>
    @can('create', \App\Models\Product::class)
        <a class="btn btn-primary" href="{{ route('admin.products.create') }}">+ Thêm sản phẩm</a>
    @endcan
</div>

<form class="card toolbar" method="get">
    <input class="input" style="flex:1 1 220px" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tên hoặc SKU">
    <select class="input" style="width:auto" name="category">
        <option value="">Tất cả danh mục</option>
        @foreach ($categories as $category)
            <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
        @endforeach
    </select>
    <select class="input" style="width:auto" name="status">
        <option value="">Mọi trạng thái</option>
        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Đang bán</option>
        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Ngừng bán</option>
        <option value="low_stock" @selected(($filters['status'] ?? '') === 'low_stock')>Sắp hết hàng</option>
    </select>
    <button class="btn btn-outline" type="submit">Lọc</button>
</form>

<div class="card table-wrap mt">
    <table class="table">
        <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Giá</th><th>Tồn kho</th><th>Đã bán</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td><strong>{{ $product->name }}</strong><div class="muted small">{{ $product->sku }}</div></td>
                <td>{{ $product->category->name }}</td>
                <td>@vnd($product->price)</td>
                <td @style(['color: var(--danger); font-weight: 700' => $product->stock <= \App\Models\Product::LOW_STOCK_THRESHOLD])>{{ $product->stock }}</td>
                <td>{{ $product->sold_count }}</td>
                <td>{!! $product->is_active ? '<span class="pill pill-completed">Đang bán</span>' : '<span class="pill">Ngừng bán</span>' !!}</td>
                <td style="white-space:nowrap">
                    <a class="btn btn-outline btn-sm" href="{{ route('admin.products.edit', $product) }}">Sửa</a>
                    @can('delete', $product)
                        <form action="{{ route('admin.products.destroy', $product) }}" method="post" style="display:inline" onsubmit="return confirm('Xóa sản phẩm này?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" type="submit">Xóa</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="empty">Không có sản phẩm.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="pagination-wrap">{{ $products->links() }}</div>
@endsection
