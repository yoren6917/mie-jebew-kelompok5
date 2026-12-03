<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'category',
        'amount',
        'expense_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'bahan_baku' => 'Bahan Baku & Bumbu',
            'kemasan' => 'Kemasan & Perlengkapan',
            'operasional' => 'Operasional (Gas, Listrik, Air)',
            'marketing' => 'Promosi & Iklan',
            'gaji' => 'Tenaga Kerja / Staff',
            'lainnya' => 'Lainnya',
        ];
    }
}
