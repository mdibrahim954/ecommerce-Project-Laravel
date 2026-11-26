<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Badge tone used by the x-badge component. */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Confirmed, self::Processing => 'brand',
            self::Shipped => 'blue',
            self::Delivered => 'green',
            self::Cancelled, self::Returned => 'red',
        };
    }

    /** Whether the order's items are held by or sold to the customer. */
    public function holdsStock(): bool
    {
        return ! in_array($this, [self::Cancelled, self::Returned], true);
    }

    /**
     * The happy-path steps shown on the order tracker.
     *
     * @return list<self>
     */
    public static function steps(): array
    {
        return [self::Pending, self::Confirmed, self::Processing, self::Shipped, self::Delivered];
    }
}
