<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Maintenance extends Model
{
    protected $fillable = [
    'tricycle_id',
    'service_type',
    'other_reason',
    'service_date',
    'service_cost',
    'next_service_date',
    'notes',
    'status',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'next_service_date' => 'date',
            'service_cost' => 'decimal:2',
        ];
    }

    public function tricycle(): BelongsTo
    {
        return $this->belongsTo(Tricycle::class);
    }
}
