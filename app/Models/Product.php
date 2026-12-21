<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /** Products at or below this stock level show up in the "low stock" report */
    public const LOW_STOCK_THRESHOLD = 5;

    protected $fillable = [
        'category_id', 'name', 'slug', 'sku', 'description',
        'price', 'compare_at_price', 'stock', 'is_active', 'image_url',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'sold_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @param Builder<Product> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Catalog filters shared by the API and the storefront.
     *
     * @param  Builder<Product>  $query
     * @param  array{q?: ?string, category?: ?string, min_price?: mixed, max_price?: mixed, in_stock?: mixed, sort?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn (Builder $w) => $w->where('name', 'like', $like)->orWhere('sku', 'like', $like));
            })
            ->when($filters['category'] ?? null, function (Builder $q, string $slug) {
                $q->whereHas('category', fn (Builder $c) => $c->where('slug', $slug));
            })
            ->when(isset($filters['min_price']) && $filters['min_price'] !== '', fn (Builder $q) => $q->where('price', '>=', (int) $filters['min_price']))
            ->when(isset($filters['max_price']) && $filters['max_price'] !== '', fn (Builder $q) => $q->where('price', '<=', (int) $filters['max_price']))
            ->when(filter_var($filters['in_stock'] ?? false, FILTER_VALIDATE_BOOLEAN), fn (Builder $q) => $q->where('stock', '>', 0));

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'best_selling' => $query->orderByDesc('sold_count')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->latest('id'),
        };
    }

    public function isInStock(int $quantity = 1): bool
    {
        return $this->stock >= $quantity;
    }

    public function discountPercent(): ?int
    {
        if (! $this->compare_at_price || $this->compare_at_price <= $this->price) {
            return null;
        }

        return (int) round(100 - $this->price * 100 / $this->compare_at_price);
    }
}
