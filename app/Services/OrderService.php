<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Move an order to a new status, enforcing the state machine in OrderStatus.
     * Cancelling puts the stock back and frees the coupon redemption.
     *
     * @throws BusinessRuleException
     */
    public function changeStatus(Order $order, OrderStatus $to, User $actor, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $to, $actor, $note) {
            // Re-read under lock: another admin may have changed it a second ago
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw new BusinessRuleException(
                    "Không thể chuyển đơn hàng từ \"{$from->label()}\" sang \"{$to->label()}\".",
                    ['status' => ['Chuyển trạng thái không hợp lệ.']],
                );
            }

            if ($to === OrderStatus::Cancelled) {
                $this->restock($locked);
                $locked->cancelled_at = now();
            }

            if ($to === OrderStatus::Completed) {
                $locked->completed_at = now();
            }

            $locked->status = $to;
            $locked->save();

            $locked->statusLogs()->create([
                'from_status' => $from,
                'to_status' => $to,
                'changed_by' => $actor->id,
                'note' => $note,
            ]);

            return $locked->load(['items', 'statusLogs']);
        });
    }

    /**
     * Customers may cancel their own order only while it is still pending.
     *
     * @throws BusinessRuleException
     */
    public function cancelByCustomer(Order $order, User $customer, ?string $reason = null): Order
    {
        if (! $order->status->isCancellableByCustomer()) {
            throw new BusinessRuleException('Đơn hàng đã được xử lý, không thể tự hủy. Vui lòng liên hệ cửa hàng.');
        }

        return $this->changeStatus($order, OrderStatus::Cancelled, $customer, $reason ?: 'Khách hàng hủy đơn');
    }

    private function restock(Order $order): void
    {
        foreach ($order->items()->whereNotNull('product_id')->get() as $item) {
            Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
            Product::query()->whereKey($item->product_id)->where('sold_count', '>=', $item->quantity)
                ->decrement('sold_count', $item->quantity);
        }

        if ($order->coupon_id) {
            Coupon::query()->whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
        }
    }
}
