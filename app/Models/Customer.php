<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'address',
        'credit_limit',
        'current_debt',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'current_debt' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function payments()
    {
        return $this->hasMany(CustomerPayment::class);
    }

    public function canTakeCredit(float $additionalAmount): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if ($this->credit_limit <= 0) {
            return true; // No limit specified, or trusted customer
        }
        return ($this->current_debt + $additionalAmount) <= $this->credit_limit;
    }
}
