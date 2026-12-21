<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'description' => $this->description,
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'discount_percent' => $this->discountPercent(),
            'stock' => $this->stock,
            'in_stock' => $this->stock > 0,
            'sold_count' => $this->sold_count,
            'is_active' => $this->is_active,
            'image_url' => $this->image_url,
            'category' => CategoryResource::make($this->whenLoaded('category')),
        ];
    }
}
