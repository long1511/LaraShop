<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class CartService
{
    public const MAX_QUANTITY_PER_ITEM = 99;

    public function __construct(
        private readonly PricingService $pricing,
        private readonly CouponService $coupons,
    ) {}

    /**
     * Cart lines with their product (eager loaded: one query, no N+1).
     *
     * @return Collection<int, CartItem>
     */
    public function items(User $user): Collection
    {
        return $user->cartItems()->with('product')->orderBy('id')->get();
    }

    public function add(User $user, Product $product, int $quantity = 1): CartItem
    {
        $item = CartItem::query()->firstOrNew(['user_id' => $user->id, 'product_id' => $product->id]);
        $newQuantity = ($item->exists ? $item->quantity : 0) + $quantity;

        $this->assertAvailable($product, $newQuantity);

        $item->quantity = $newQuantity;
        $item->save();

        return $item->load('product');
    }

    public function update(User $user, Product $product, int $quantity): ?CartItem
    {
        if ($quantity <= 0) {
            $this->remove($user, $product);

            return null;
        }

        $this->assertAvailable($product, $quantity);

        $item = CartItem::query()->updateOrCreate(
            ['user_id' => $user->id, 'product_id' => $product->id],
            ['quantity' => $quantity],
        );

        return $item->load('product');
    }

    public function remove(User $user, Product $product): void
    {
        $user->cartItems()->where('product_id', $product->id)->delete();
    }

    public function clear(User $user): void
    {
        $user->cartItems()->delete();
    }

    /**
     * Cart contents plus a price breakdown (optionally with a coupon applied).
     *
     * @return array{items: Collection<int, CartItem>, quote: PriceQuote, coupon: ?Coupon}
     */
    public function summary(User $user, ?string $couponCode = null): array
    {
        $items = $this->items($user);
        $subtotal = (int) $items->sum(fn (CartItem $item) => $item->lineTotal());
        $coupon = $couponCode ? $this->coupons->resolve($couponCode, $subtotal) : null;

        return [
            'items' => $items,
            'quote' => $this->pricing->quote($subtotal, $coupon),
            'coupon' => $coupon,
        ];
    }

    private function assertAvailable(Product $product, int $quantity): void
    {
        if (! $product->is_active) {
            throw new BusinessRuleException("Sản phẩm \"{$product->name}\" hiện không còn bán.");
        }

        if ($quantity > self::MAX_QUANTITY_PER_ITEM) {
            throw new BusinessRuleException('Mỗi sản phẩm chỉ được mua tối đa '.self::MAX_QUANTITY_PER_ITEM.' cái.', [
                'quantity' => ['Vượt quá số lượng tối đa cho phép.'],
            ]);
        }

        if (! $product->isInStock($quantity)) {
            throw new BusinessRuleException("Sản phẩm \"{$product->name}\" chỉ còn {$product->stock} trong kho.", [
                'quantity' => ["Chỉ còn {$product->stock} sản phẩm trong kho."],
            ]);
        }
    }
}
