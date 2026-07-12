<?php

namespace App\Models;

use App\Enums\PromotionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppliedPromotion extends Model
{
    protected $fillable = [
        'transaction_id',
        'promotion_rule_id',
        'type',
        'label',
        'eligible_qty',
        'free_qty',
        'unit_code',
        'discount_amount',
        'rule_snapshot',
        'calculation_detail',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromotionType::class,
            'eligible_qty' => 'decimal:3',
            'free_qty' => 'decimal:3',
            'discount_amount' => 'integer',
            'rule_snapshot' => 'array',
            'calculation_detail' => 'array',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function promotionRule(): BelongsTo
    {
        return $this->belongsTo(PromotionRule::class);
    }
}
