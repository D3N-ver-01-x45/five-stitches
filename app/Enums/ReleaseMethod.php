<?php

namespace App\Enums;

use App\Support\ShopSettings;

enum ReleaseMethod: string
{
    case Pickup = 'pickup';
    case Meetup = 'meetup';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::Pickup => 'Pick up',
            self::Meetup => 'Meet-up',
            self::Delivery => 'Delivery',
        };
    }

    /** Option text from Figma B4. */
    public function description(): string
    {
        return match ($this) {
            self::Pickup => (string) ShopSettings::get('shop_address'),
            self::Meetup => 'UST-Legazpi or nearby schools',
            self::Delivery => 'Within Legazpi City; fee confirmed by message',
        };
    }
}
