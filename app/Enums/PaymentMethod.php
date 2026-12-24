<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cod';
    case BankTransfer = 'bank_transfer';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Thanh toán khi nhận hàng (COD)',
            self::BankTransfer => 'Chuyển khoản ngân hàng',
            self::Online => 'Thanh toán online (thẻ, ví điện tử)',
        };
    }

    /** Paid up front through a payment gateway (the order waits for the gateway's webhook). */
    public function isOnline(): bool
    {
        return $this === self::Online;
    }
}
