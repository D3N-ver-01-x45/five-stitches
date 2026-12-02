<?php

namespace App\Models;

use App\Enums\ProductCategory;
use App\Support\Money;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category',
        'name',
        'slug',
        'description',
        'options',
        'base_price',
        'ready_min_days',
        'ready_max_days',
        'track_stock',
        'stock',
        'image',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'category' => ProductCategory::class,
            'base_price' => 'decimal:2',
            'is_active' => 'boolean',
            'ready_min_days' => 'integer',
            'ready_max_days' => 'integer',
            'track_stock' => 'boolean',
            'stock' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Products customers can see, in shop order. */
    public function scopeForSale(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term).'%';

        return $query->where(fn (Builder $q) => $q
            ->where('name', 'like', $like)
            ->orWhere('description', 'like', $like)
            ->orWhere('category', 'like', $like));
    }

    public function price(): string
    {
        return Money::peso($this->base_price);
    }

    /** "4–7 days" or "1 day" */
    public function readyIn(): string
    {
        if ($this->ready_min_days === $this->ready_max_days) {
            return $this->ready_min_days.' '.str('day')->plural($this->ready_min_days);
        }

        return "{$this->ready_min_days}–{$this->ready_max_days} days";
    }

    /** Low stock warning at or below this many pieces. */
    public const LOW_STOCK = 3;

    /**
     * Photos from the seeder live in public/images/…; photos uploaded in the
     * admin live in storage/app/public/products/… (needs `php artisan storage:link`).
     */
    public function imageUrl(): string
    {
        if (! $this->image) {
            return asset('images/five-stitches-logo.png');
        }

        return $this->hasUploadedImage() ? asset('storage/'.$this->image) : asset($this->image);
    }

    public function hasUploadedImage(): bool
    {
        return $this->image !== null && str_starts_with($this->image, 'products/');
    }

    public function isSoldOut(): bool
    {
        return $this->track_stock && $this->stock <= 0;
    }

    public function isLowStock(): bool
    {
        return $this->track_stock && $this->stock > 0 && $this->stock <= self::LOW_STOCK;
    }

    /** Most a customer can order right now. */
    public function maxOrderable(int $limit): int
    {
        return $this->track_stock ? min($limit, max(0, $this->stock)) : $limit;
    }

    /** "Made to order", "Sold out", "Only 2 left", "8 in stock" */
    public function stockLabel(): string
    {
        return match (true) {
            ! $this->track_stock => 'Made to order',
            $this->stock <= 0 => 'Sold out',
            $this->isLowStock() => "Only {$this->stock} left",
            default => "{$this->stock} in stock",
        };
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('track_stock', true)->where('stock', '<=', self::LOW_STOCK);
    }
}
