<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tricycle extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'unit_number',
        'plate_number',
        'model',
        'daily_rate',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'decimal:2',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function maintenances(): HasMany
{
    return $this->hasMany(Maintenance::class);
}
}
