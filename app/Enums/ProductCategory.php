<?php

namespace App\Enums;

enum ProductCategory: string
{
    case Bags = 'bags';
    case Pouches = 'pouches';
    case Keychains = 'keychains';
    case Flowers = 'flowers';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Best guess from a product name, e.g. "Mini Sling Bag" → Bags. */
    public static function guessFromName(string $name): ?self
    {
        $name = strtolower($name);

        return match (true) {
            str_contains($name, 'bag'), str_contains($name, 'tote'), str_contains($name, 'sling') => self::Bags,
            str_contains($name, 'pouch'), str_contains($name, 'purse') => self::Pouches,
            str_contains($name, 'keychain') => self::Keychains,
            str_contains($name, 'flower'), str_contains($name, 'tulip'), str_contains($name, 'rose'),
            str_contains($name, 'sunflower'), str_contains($name, 'bouquet') => self::Flowers,
            default => null,
        };
    }
}
