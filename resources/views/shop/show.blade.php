@extends('layouts.app')

@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit((string) $product->description, 150))

@section('content')
<p class="small mb"><a href="{{ route('shop.index') }}">Cửa hàng</a> / <a href="{{ route('shop.index', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a></p>

<div class="detail">
    <img src="{{ $product->image_url ?: 'https://placehold.co/600x600?text=LaraShop' }}" alt="{{ $product->name }}" width="600" height="600">
    <div class="stack">
        <div>
            <h1>{{ $product->name }}</h1>
            <p class="muted small">SKU: {{ $product->sku }} · Đã bán {{ $product->sold_count }}</p>
        </div>
        <div>
            <span class="price" style="font-size:1.6rem">@vnd($product->price)</span>
            @if ($product->discountPercent())
                <span class="muted strike">@vnd($product->compare_at_price)</span>
                <span class="sale">-{{ $product->discountPercent() }}%</span>
            @endif
        </div>
        <p>
            @if ($product->stock > 0)
                <span class="pill pill-completed">Còn {{ $product->stock }} sản phẩm</span>
            @else
                <span class="pill pill-cancelled">Hết hàng</span>
            @endif
        </p>

        @auth
            <form action="{{ route('cart.store') }}" method="post" class="toolbar" style="justify-content:flex-start">
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <label for="quantity" class="sr-only">Số lượng</label>
                <input id="quantity" class="input qty" type="number" name="quantity" value="1" min="1" max="{{ max(1, min($product->stock, 99)) }}">
                <button class="btn btn-primary" type="submit" @disabled($product->stock < 1)>Thêm vào giỏ</button>
            </form>
        @else
            <a class="btn btn-primary" href="{{ route('login') }}">Đăng nhập để mua hàng</a>
        @endauth

        @if ($product->description)
            <div class="card">
                <h2>Mô tả</h2>
                <p style="white-space: pre-line">{{ $product->description }}</p>
            </div>
        @endif
    </div>
</div>

@if ($related->isNotEmpty())
    <h2 class="mt">Sản phẩm cùng danh mục</h2>
    <div class="products">
        @foreach ($related as $item)
            @include('partials.product-card', ['product' => $item])
        @endforeach
    </div>
@endif
@endsection
