<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Events\OrderPlaced;
use App\Exceptions\BusinessRuleException;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly CouponService $coupons,
    ) {}

    /**
     * Turn the user's cart into an order.
     *
     * Everything happens in ONE database transaction:
     *  1. product rows are locked (SELECT ... FOR UPDATE), always in id order to avoid deadlocks,
     *     so two customers cannot buy the last item at the same time;
     *  2. stock and prices are re-checked against the locked rows (the cart may be stale);
     *  3. the coupon row is locked too, so a limited coupon cannot be over-redeemed;
     *  4. order + line items (price snapshot) are written, stock decremented, cart cleared.
     * If any step fails, nothing is saved.
     *
     * @param  array{shipping_name: string, shipping_phone: string, shipping_address: string, payment_method: string, note?: ?string, coupon_code?: ?string}  $data
     *
     * @throws BusinessRuleException
     */
    public function placeOrder(User $user, array $data): Order
    {
        $order = DB::transaction(function () use ($user, $data) {
            $cartItems = $user->cartItems()->get();

            if ($cartItems->isEmpty()) {
                throw new BusinessRuleException('Giỏ hàng đang trống.');
            }

            $products = Product::query()
                ->whereIn('id', $cartItems->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotal = 0;

            foreach ($cartItems as $cartItem) {
                /** @var CartItem $cartItem */
                $product = $products->get($cartItem->product_id);

                if ($product === null || ! $product->is_active) {
                    throw new BusinessRuleException('Một sản phẩm trong giỏ hàng không còn bán. Vui lòng cập nhật giỏ hàng.');
                }

                if (! $product->isInStock($cartItem->quantity)) {
                    throw new BusinessRuleException(
                        "Sản phẩm \"{$product->name}\" chỉ còn {$product->stock} trong kho.",
                        ['cart' => ["{$product->name}: chỉ còn {$product->stock} sản phẩm."]],
                    );
                }

                $lineTotal = $product->price * $cartItem->quantity;
                $subtotal += $lineTotal;
                $lines[] = [
                    'product' => $product,
                    'quantity' => $cartItem->quantity,
                    'line_total' => $lineTotal,
                ];
            }

            $coupon = ! empty($data['coupon_code'])
                ? $this->coupons->resolve($data['coupon_code'], $subtotal, lock: true)
                : null;

            $quote = $this->pricing->quote($subtotal, $coupon);

            $order = Order::query()->create([
                'code' => $this->generateCode(),
                'user_id' => $user->id,
                'status' => OrderStatus::Pending,
                'payment_method' => PaymentMethod::from($data['payment_method']),
                'subtotal' => $quote->subtotal,
                'discount_total' => $quote->discount,
                'shipping_fee' => $quote->shippingFee,
                'total' => $quote->total,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'shipping_name' => $data['shipping_name'],
                'shipping_phone' => $data['shipping_phone'],
                'shipping_address' => $data['shipping_address'],
                'note' => $data['note'] ?? null,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit_price' => $product->price,
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                // Atomic SQL updates (stock = stock - n), safe even outside the lock
                $product->decrement('stock', $line['quantity']);
                $product->increment('sold_count', $line['quantity']);
            }

            $coupon?->increment('used_count');

            $order->statusLogs()->create([
                'from_status' => null,
                'to_status' => OrderStatus::Pending,
                'changed_by' => $user->id,
                'note' => 'Đơn hàng được tạo',
            ]);

            $user->cartItems()->delete();

            return $order;
        });

        // Side effects (email) only after the transaction has committed
        OrderPlaced::dispatch($order);

        return $order->load('items');
    }

    /**
     * Human-friendly, non-guessable order code, e.g. LS261221-7K2QXM.
     */
    private function generateCode(): string
    {
        do {
            $code = 'LS'.now()->format('ymd').'-'.Str::upper(Str::random(6));
        } while (Order::query()->where('code', $code)->exists());

        return $code;
    }
}
