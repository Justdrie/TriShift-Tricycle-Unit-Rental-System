<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Assignment extends Model
{
    protected $fillable = [
        'driver_id',
        'tricycle_id',
        'start_date',
        'expected_return_date',
        'actual_return_date',
        'daily_rate',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_return_date' => 'date',
            'actual_return_date' => 'date',
            'daily_rate' => 'decimal:2',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function tricycle(): BelongsTo
    {
        return $this->belongsTo(Tricycle::class);
    }

    public function driverSwaps(): HasMany
{
    return $this->hasMany(DriverSwap::class);
}
public function payments(): HasMany
{
    return $this->hasMany(Payment::class);
}

public function rentalDays(): int
{
    if (!$this->start_date || !$this->actual_return_date) {
        return 0;
    }

    return max(
        1,
        $this->start_date->diffInDays($this->actual_return_date)
    );
}

public function totalRentalFee(): float
{
    return round(
        $this->rentalDays() * (float) $this->daily_rate,
        2
    );
}
}
