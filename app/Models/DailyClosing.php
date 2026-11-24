<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyClosing extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'opening_cash',
        'expected_cash',
        'counted_cash',
        'cash_difference',
        'telebirr_total',
        'bank_total',
        'credit_total',
        'total_sales_amount',
        'total_expenses_amount',
        'transactions_count',
        'notes',
        'closed_by',
        'closed_at',
    ];

    protected $casts = [
        'date' => 'date',
        'opening_cash' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'counted_cash' => 'decimal:2',
        'cash_difference' => 'decimal:2',
        'telebirr_total' => 'decimal:2',
        'bank_total' => 'decimal:2',
        'credit_total' => 'decimal:2',
        'total_sales_amount' => 'decimal:2',
        'total_expenses_amount' => 'decimal:2',
        'closed_at' => 'datetime',
    ];

    public function closedByUser()
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
