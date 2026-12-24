<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashPeriod extends Model
{
    use HasFactory;

    /** Uang kas per minggu. */
    public const PER_MINGGU = 5000;

    protected $fillable = [
        'name',
        'weeks_count',
        'amount',
        'due_date',
        'is_active',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'weeks_count' => 'integer',
        'amount' => 'integer',
        'due_date' => 'date',
    ];

    public function payments()
    {
        return $this->hasMany(CashPayment::class);
    }
}
