<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaundryPackage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'legacy_id',
        'service_category_id',
        'service_type_id',
        'unit_id',
        'name',
        'price',
        'duration_minutes',
        'is_reward_eligible',
        'is_daily_promo_eligible',
        'is_shoes_promo_eligible',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'duration_minutes' => 'integer',
            'is_reward_eligible' => 'boolean',
            'is_daily_promo_eligible' => 'boolean',
            'is_shoes_promo_eligible' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
