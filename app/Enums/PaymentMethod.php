<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cod';
    case Bkash = 'bkash';
    case Nagad = 'nagad';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Cash on delivery',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
        };
    }

    public function needsTransactionId(): bool
    {
        return $this !== self::CashOnDelivery;
    }
}
