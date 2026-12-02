<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Shop settings from the admin "Shop settings" page.
 * Anything left empty there falls back to .env / config/shop.php.
 */
class ShopSettings
{
    public const KEYS = [
        'shop_address' => 'shop.address',
        'shop_contact' => 'shop.contact',
        'gcash_name' => 'shop.gcash.name',
        'gcash_number' => 'shop.gcash.number',
        'gcash_qr' => 'shop.gcash.qr',
        'gcash_payment_link' => 'shop.gcash.payment_link',
        'show_home_video' => 'shop.home_video',
    ];

    public const HOME_VIDEO = 'videos/five-stitches-ad.mp4';

    public const HOME_VIDEO_POSTER = 'videos/five-stitches-ad-poster.webp';

    private const CACHE_KEY = 'shop-settings';

    /** @return array<string, string|null> values saved in the admin */
    private static function saved(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });
    }

    public static function get(string $key): ?string
    {
        $value = self::saved()[$key] ?? null;

        if ($value === null || $value === '') {
            $value = config(self::KEYS[$key] ?? '');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return $value === '' || $value === null ? null : (string) $value;
    }

    /** @param  array<string, string|null>  $values */
    public static function save(array $values): void
    {
        foreach (array_intersect_key($values, self::KEYS) as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /** Video ad on the homepage: switched on and the file is there. */
    public static function showHomeVideo(): bool
    {
        return self::get('show_home_video') !== '0' && is_file(public_path(self::HOME_VIDEO));
    }

    /** Saved in the admin = uploaded to storage; from .env = a path under public/. */
    public static function gcashQrUrl(): ?string
    {
        $uploaded = self::saved()['gcash_qr'] ?? null;

        if ($uploaded) {
            return asset('storage/'.$uploaded);
        }

        $fromEnv = config('shop.gcash.qr');

        return $fromEnv && is_file(public_path($fromEnv)) ? asset($fromEnv) : null;
    }

    public static function uploadedGcashQr(): ?string
    {
        return self::saved()['gcash_qr'] ?? null;
    }

    /** @return array{name: ?string, number: ?string, qr: ?string, payment_link: ?string} */
    public static function gcash(): array
    {
        return [
            'name' => self::get('gcash_name'),
            'number' => self::get('gcash_number'),
            'qr' => self::gcashQrUrl(),
            'payment_link' => self::get('gcash_payment_link'),
        ];
    }
}
