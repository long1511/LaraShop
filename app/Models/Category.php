<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    public const CACHE_KEY = 'catalog.categories';

    protected $fillable = ['name', 'slug', 'description'];

    /**
     * The category list is read on every page but rarely changes, so it is cached
     * and the cache is invalidated whenever a category is written.
     */
    protected static function booted(): void
    {
        $flush = fn () => Cache::forget(self::CACHE_KEY);
        static::saved($flush);
        static::deleted($flush);
    }

    /**
     * All categories with their number of active products, cached for an hour.
     *
     * Plain arrays are cached, not models: Laravel's cache refuses to unserialize
     * arbitrary objects (security hardening), so cached models come back broken
     * on serialising stores (database, redis, file). hydrate() rebuilds the models.
     *
     * @return Collection<int, Category>
     */
    public static function cachedWithProductCounts(): Collection
    {
        $rows = Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => static::query()
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get()
            ->toArray());

        return static::hydrate($rows);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
