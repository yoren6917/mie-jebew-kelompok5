<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'method',
        'gateway_provider',
        'amount',
        'status',
        'reference_number',
        'gateway_reference',
        'qris_payload',
        'qris_image_url',
        'qris_expires_at',
        'sender_name',
        'proof_path',
        'paid_at',
        'confirmed_at',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'qris_expires_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function getProofUrlAttribute(): ?string
    {
        if (empty($this->proof_path)) {
            return null;
        }

        if (Str::startsWith($this->proof_path, ['http://', 'https://'])) {
            return $this->proof_path;
        }

        return asset('storage/'.ltrim($this->proof_path, '/'));
    }
}
