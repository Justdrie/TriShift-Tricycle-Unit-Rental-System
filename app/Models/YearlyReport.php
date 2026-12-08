<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YearlyReport extends Model
{
    protected $fillable = [
        'year',
        'total_collections',
        'total_maintenance_cost',
        'payment_count',
        'maintenance_count',
        'is_closed',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'total_collections' => 'decimal:2',
            'total_maintenance_cost' => 'decimal:2',
            'payment_count' => 'integer',
            'maintenance_count' => 'integer',
            'is_closed' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }
}