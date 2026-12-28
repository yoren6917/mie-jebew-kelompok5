<?php

namespace App\Models;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_id',
        'user_id',
        'channel',
        'customer_name',
        'customer_whatsapp',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'delivery_distance_km',
        'fulfillment_method',
        'status',
        'subtotal',
        'delivery_fee',
        'additional_fee',
        'discount_amount',
        'commission_rate',
        'commission_amount',
        'total_amount',
        'net_revenue',
        'payment_method',
        'payment_status',
        'customer_notes',
        'external_reference',
        'ordered_at',
        'prepared_at',
        'packed_at',
        'dispatched_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'additional_fee' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'net_revenue' => 'decimal:2',
            'delivery_latitude' => 'float',
            'delivery_longitude' => 'float',
            'delivery_distance_km' => 'decimal:2',
            'ordered_at' => 'datetime',
            'prepared_at' => 'datetime',
            'packed_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class)->orderByDesc('created_at');
    }

    public function statusEnum(): OrderStatus
    {
        return OrderStatus::tryFrom($this->status) ?? OrderStatus::BaruMasuk;
    }

    public function channelEnum(): OrderChannel
    {
        return OrderChannel::tryFrom($this->channel) ?? OrderChannel::Website;
    }

    public function paymentMethodEnum(): PaymentMethod
    {
        return PaymentMethod::tryFrom($this->payment_method) ?? PaymentMethod::Tunai;
    }

    public function fulfillmentLabel(): string
    {
        return match ($this->fulfillment_method) {
            'pickup', 'dine_in' => 'Ambil Sendiri (Pickup)',
            default => 'Delivery / Antar',
        };
    }

    public static function generateOrderNumber(): string
    {
        $prefix = 'MJB-'.now()->format('ymd').'-';
        $countToday = self::query()
            ->where('order_number', 'like', $prefix.'%')
            ->count();

        do {
            $countToday++;
            $candidate = $prefix.str_pad((string) $countToday, 4, '0', STR_PAD_LEFT);
        } while (self::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
