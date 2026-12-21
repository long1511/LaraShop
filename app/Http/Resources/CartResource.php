<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use App\Services\PriceQuote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Wraps CartService::summary(): ['items' => Collection, 'quote' => PriceQuote, 'coupon' => ?Coupon]
 */
class CartResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PriceQuote $quote */
        $quote = $this->resource['quote'];

        return [
            'items' => $this->resource['items']->map(fn (CartItem $item) => [
                'product' => ProductResource::make($item->product),
                'quantity' => $item->quantity,
                'line_total' => $item->lineTotal(),
            ])->values(),
            'items_count' => (int) $this->resource['items']->sum('quantity'),
            ...$quote->toArray(),
        ];
    }
}
