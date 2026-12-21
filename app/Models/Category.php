<?php

namespace App\Models;

use Database\Factories\CategoryFactory;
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

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
