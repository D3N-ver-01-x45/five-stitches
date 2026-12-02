<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case GCash = 'gcash';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::GCash => 'GCash',
            self::Cash => 'Cash',
        };
    }

    /** Option text for the order form (Figma B4). */
    public function description(): string
    {
        return match ($this) {
            self::GCash => 'Send the 50% down payment by GCash right after you order',
            self::Cash => 'Pay the down payment in person at pickup or meet-up',
        };
    }
}
