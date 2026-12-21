<?php

namespace App\Models;

use App\Enums\CouponType;
use Carbon\CarbonInterface;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected $fillable = [
        'code', 'type', 'value', 'min_order_total', 'max_discount',
        'usage_limit', 'starts_at', 'expires_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'min_order_total' => 'integer',
            'max_discount' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** Codes are case-insensitive for customers: stored and looked up in upper case. */
    public function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = strtoupper(trim($value));
    }

    /**
     * Why the coupon cannot be used for this order, or null if it can.
     */
    public function rejectionReason(int $subtotal, ?CarbonInterface $now = null): ?string
    {
        $now ??= now();

        return match (true) {
            ! $this->is_active => 'Mã giảm giá không còn hiệu lực.',
            $this->starts_at !== null && $now->lt($this->starts_at) => 'Mã giảm giá chưa đến thời gian áp dụng.',
            $this->expires_at !== null && $now->gt($this->expires_at) => 'Mã giảm giá đã hết hạn.',
            $this->usage_limit !== null && $this->used_count >= $this->usage_limit => 'Mã giảm giá đã hết lượt sử dụng.',
            $subtotal < $this->min_order_total => 'Đơn hàng chưa đạt giá trị tối thiểu '.number_format($this->min_order_total, 0, ',', '.').'₫ để dùng mã này.',
            default => null,
        };
    }

    /**
     * Discount amount in VND for a given subtotal. Never exceeds the subtotal or max_discount.
     */
    public function discountFor(int $subtotal): int
    {
        $discount = match ($this->type) {
            CouponType::Percent => intdiv($subtotal * min($this->value, 100), 100),
            CouponType::Fixed => $this->value,
        };

        if ($this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }
}
