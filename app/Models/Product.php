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
        'image_path',
        'spice_level',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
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
}
