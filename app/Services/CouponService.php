<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Coupon;

class CouponService
{
    /**
     * Find a coupon that can be applied to this subtotal.
     *
     * @param  bool  $lock  lock the row (inside a transaction) so two checkouts
     *                      cannot both use the last remaining redemption
     *
     * @throws BusinessRuleException
     */
    public function resolve(string $code, int $subtotal, bool $lock = false): Coupon
    {
        $query = Coupon::query()->where('code', strtoupper(trim($code)));

        if ($lock) {
            $query->lockForUpdate();
        }

        $coupon = $query->first();

        if ($coupon === null) {
            throw new BusinessRuleException('Mã giảm giá không tồn tại.', ['coupon_code' => ['Mã giảm giá không tồn tại.']]);
        }

        if ($reason = $coupon->rejectionReason($subtotal)) {
            throw new BusinessRuleException($reason, ['coupon_code' => [$reason]]);
        }

        return $coupon;
    }
}
