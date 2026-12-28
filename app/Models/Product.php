<?php

namespace App\Models;

use App\Enums\OrderChannel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'base_price',
        'stock_portions',
        'image_path',
        'spice_level',
        'is_featured',
        'is_active',
        'is_discontinued',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'stock_portions' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'is_discontinued' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function platformPrices(): HasMany
    {
        return $this->hasMany(ProductPlatformPrice::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function getPriceForChannel(OrderChannel|string $channel): float
    {
        $channelSlug = $channel instanceof OrderChannel ? $channel->value : $channel;

        if ($channelSlug === OrderChannel::WhatsApp->value) {
            $channelSlug = OrderChannel::Website->value;
        }

        $prices = $this->relationLoaded('platformPrices')
            ? $this->platformPrices
            : $this->platformPrices()->get();

        $matched = $prices->firstWhere('channel', $channelSlug);

        if ($matched !== null && (float) $matched->price > 0) {
            return (float) $matched->price;
        }

        return (float) $this->base_price;
    }

    public function getWebsitePriceAttribute(): float
    {
        return $this->getPriceForChannel(OrderChannel::Website);
    }

    public function getImageUrlAttribute(): string
    {
        if (empty($this->image_path)) {
            return asset('images/menu/mie-jebew-original.jpg');
        }

        if (Str::startsWith($this->image_path, ['http://', 'https://'])) {
            return $this->image_path;
        }

        if (Str::startsWith($this->image_path, ['images/', '/images/'])) {
            return asset(ltrim($this->image_path, '/'));
        }

        return asset('storage/'.ltrim($this->image_path, '/'));
    }

    /**
     * Status otomatis ketersediaan menu:
     * - discontinued: Tidak Lagi Dijual (is_discontinued = true atau is_active = false)
     * - out_of_stock: Habis (stock_portions <= 0)
     * - available: Tersedia (stock_portions > 0)
     */
    public function availabilityKey(): string
    {
        if ($this->is_discontinued || ! $this->is_active) {
            return 'discontinued';
        }

        if ((int) $this->stock_portions <= 0) {
            return 'out_of_stock';
        }

        return 'available';
    }

    public function availabilityLabel(): string
    {
        return match ($this->availabilityKey()) {
            'discontinued' => 'Tidak Lagi Dijual',
            'out_of_stock' => 'Habis',
            default => 'Tersedia',
        };
    }

    public function availabilityBadgeClasses(): string
    {
        return match ($this->availabilityKey()) {
            'discontinued' => 'bg-stone-200 text-stone-700 border-stone-300',
            'out_of_stock' => 'bg-rose-100 text-rose-800 border-rose-200',
            default => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        };
    }

    public function isOrderable(): bool
    {
        return $this->availabilityKey() === 'available';
    }
}
