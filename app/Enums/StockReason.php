<?php

namespace App\Enums;

enum StockReason: string
{
    case Initial = 'initial';
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Return = 'return';
    case Found = 'found';
    case Damage = 'damage';
    case Count = 'count';
    case Edit = 'edit';

    public function label(): string
    {
        return match ($this) {
            self::Initial => 'First stock',
            self::Purchase => 'Purchase received',
            self::Sale => 'Sold',
            self::Return => 'Returned or cancelled',
            self::Found => 'Added',
            self::Damage => 'Damaged or lost',
            self::Count => 'Stock count',
            self::Edit => 'Edited on product',
        };
    }

    /** Badge tone used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Purchase, self::Found, self::Initial => 'green',
            self::Sale => 'brand',
            self::Return => 'blue',
            self::Damage => 'red',
            self::Count, self::Edit => 'gray',
        };
    }
}
