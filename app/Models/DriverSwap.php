<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverSwap extends Model
{
    protected $fillable = [
        'assignment_id',
        'previous_driver_id',
        'replacement_driver_id',
        'swap_date',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'swap_date' => 'date',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function previousDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'previous_driver_id');
    }

    public function replacementDriver(): BelongsTo
    {
        return $this->belongsTo(Driver::class, 'replacement_driver_id');
    }
}
