<?php

namespace App\Enums;

/**
 * Order lifecycle as a small state machine:
 *
 *   pending ──► confirmed ──► shipping ──► completed
 *      │            │
 *      └────────────┴──► cancelled
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipping = 'shipping';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã xác nhận',
            self::Shipping => 'Đang giao',
            self::Completed => 'Hoàn thành',
            self::Cancelled => 'Đã hủy',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipping, self::Cancelled],
            self::Shipping => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /**
     * Customers may only cancel orders that the shop has not processed yet.
     */
    public function isCancellableByCustomer(): bool
    {
        return $this === self::Pending;
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
