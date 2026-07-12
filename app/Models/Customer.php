<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'legacy_id',
        'name',
        'normalized_name',
        'phone',
        'normalized_phone',
        'address',
        'points_balance',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'points_balance' => 'integer',
        ];
    }
}
