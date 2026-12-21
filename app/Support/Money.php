<?php

namespace App\Support;

final class Money
{
    /** 1250000 -> "1.250.000 ₫" (Vietnamese format, VND has no decimals) */
    public static function format(int|float|null $amount): string
    {
        return number_format((int) ($amount ?? 0), 0, ',', '.').' ₫';
    }
}
