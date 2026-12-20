<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

class Plan extends Model
{
    use CentralConnection;

    protected $table = 'plans';

    protected $fillable = [
        'code',
        'name',
        'description',
        'price_monthly',
        'max_branches',
        'max_users',
        'allowed_modules',
        'allowed_features',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'max_branches' => 'integer',
        'max_users' => 'integer',
        'allowed_modules' => 'array',
        'allowed_features' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
