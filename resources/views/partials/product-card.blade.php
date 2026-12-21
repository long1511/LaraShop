<article class="product-card">
    <a href="{{ route('shop.show', $product) }}">
        <img src="{{ $product->image_url ?: 'https://placehold.co/400x400?text=LaraShop' }}" alt="{{ $product->name }}" loading="lazy" width="400" height="400">
    </a>
    <div class="product-card__body">
        <a class="product-card__name" href="{{ route('shop.show', $product) }}">{{ $product->name }}</a>
        <div>
            <span class="price">@vnd($product->price)</span>
            @if ($product->discountPercent())
                <span class="sale">-{{ $product->discountPercent() }}%</span>
            @endif
        </div>
        @if ($product->compare_at_price)
            <span class="muted small strike">@vnd($product->compare_at_price)</span>
        @endif
        <span class="muted small">{{ $product->stock > 0 ? 'Đã bán '.$product->sold_count : 'Hết hàng' }}</span>
    </div>
</article>
