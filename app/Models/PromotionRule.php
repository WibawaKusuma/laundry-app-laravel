<?php

namespace App\Models;

use App\Enums\PromotionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PromotionRule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'type',
        'name',
        'label',
        'is_active',
        'priority',
        'min_qty',
        'free_qty',
        'unit_code',
        'conditions',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromotionType::class,
            'is_active' => 'boolean',
            'priority' => 'integer',
            'min_qty' => 'decimal:3',
            'free_qty' => 'decimal:3',
            'conditions' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function appliedPromotions(): HasMany
    {
        return $this->hasMany(AppliedPromotion::class);
    }
}
