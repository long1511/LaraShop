@extends('layouts.app')

@section('title', request('q') ? 'Tìm "'.request('q').'"' : 'Cửa hàng')

@section('content')
<div class="shop">
    <aside class="card filters" aria-label="Danh mục">
        <h2>Danh mục</h2>
        <a href="{{ route('shop.index', request()->except(['category', 'page'])) }}" @class(['active' => empty($filters['category'])])>
            Tất cả
        </a>
        @foreach ($categories as $category)
            <a href="{{ route('shop.index', [...request()->except('page'), 'category' => $category->slug]) }}"
               @class(['active' => ($filters['category'] ?? null) === $category->slug])>
                <span>{{ $category->name }}</span><span class="muted">{{ $category->products_count }}</span>
            </a>
        @endforeach

        <h2 class="mt">Khoảng giá</h2>
        <form method="get" action="{{ route('shop.index') }}">
            @foreach (request()->except(['min_price', 'max_price', 'page']) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <div class="field"><input class="input" type="number" name="min_price" min="0" step="100000" placeholder="Từ (₫)" value="{{ $filters['min_price'] ?? '' }}"></div>
            <div class="field"><input class="input" type="number" name="max_price" min="0" step="100000" placeholder="Đến (₫)" value="{{ $filters['max_price'] ?? '' }}"></div>
            <button class="btn btn-outline btn-block" type="submit">Lọc</button>
        </form>
    </aside>

    <section>
        <div class="toolbar">
            <div>
                <h1>{{ request('q') ? 'Kết quả cho "'.request('q').'"' : 'Sản phẩm' }}</h1>
                <p class="muted">{{ $products->total() }} sản phẩm</p>
            </div>
            <form method="get" action="{{ route('shop.index') }}">
                @foreach (request()->except(['sort', 'page']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="sort" class="sr-only">Sắp xếp</label>
                <select id="sort" name="sort" class="input" onchange="this.form.submit()">
                    @foreach (['newest' => 'Mới nhất', 'best_selling' => 'Bán chạy', 'price_asc' => 'Giá tăng dần', 'price_desc' => 'Giá giảm dần', 'name' => 'Tên A-Z'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if ($products->isEmpty())
            <div class="card empty">Không tìm thấy sản phẩm phù hợp.</div>
        @else
            <div class="products">
                @foreach ($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @endif
    </section>
</div>
@endsection
