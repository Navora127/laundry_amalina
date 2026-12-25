<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'closed_by',
    'status',
    'opening_cash',
    'total_cash_sales',
    'total_non_cash_sales',
    'expected_cash',
    'closing_cash',
    'difference_amount',
    'transaction_count',
    'opening_notes',
    'closing_notes',
    'opened_at',
    'closed_at',
])]
class CashierShift extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShiftStatus::class,
            'opening_cash' => 'integer',
            'total_cash_sales' => 'integer',
            'total_non_cash_sales' => 'integer',
            'expected_cash' => 'integer',
            'closing_cash' => 'integer',
            'difference_amount' => 'integer',
            'transaction_count' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function isOpen(): bool
    {
        return $this->status === ShiftStatus::Open;
    }
}
