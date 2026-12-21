<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    /** @return array<string, array{OrderStatus, OrderStatus, bool}> */
    public static function transitions(): array
    {
        return [
            'pending -> confirmed' => [OrderStatus::Pending, OrderStatus::Confirmed, true],
            'pending -> cancelled' => [OrderStatus::Pending, OrderStatus::Cancelled, true],
            'pending -> completed (skip)' => [OrderStatus::Pending, OrderStatus::Completed, false],
            'confirmed -> shipping' => [OrderStatus::Confirmed, OrderStatus::Shipping, true],
            'confirmed -> cancelled' => [OrderStatus::Confirmed, OrderStatus::Cancelled, true],
            'shipping -> completed' => [OrderStatus::Shipping, OrderStatus::Completed, true],
            'shipping -> cancelled (too late)' => [OrderStatus::Shipping, OrderStatus::Cancelled, false],
            'completed -> anything' => [OrderStatus::Completed, OrderStatus::Pending, false],
            'cancelled -> anything' => [OrderStatus::Cancelled, OrderStatus::Confirmed, false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_transitions(OrderStatus $from, OrderStatus $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }

    public function test_only_pending_orders_can_be_cancelled_by_customers(): void
    {
        $this->assertTrue(OrderStatus::Pending->isCancellableByCustomer());
        $this->assertFalse(OrderStatus::Confirmed->isCancellableByCustomer());
    }

    public function test_final_states(): void
    {
        $this->assertTrue(OrderStatus::Completed->isFinal());
        $this->assertTrue(OrderStatus::Cancelled->isFinal());
        $this->assertFalse(OrderStatus::Shipping->isFinal());
    }
}
