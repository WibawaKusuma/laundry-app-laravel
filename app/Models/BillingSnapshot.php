<?php

namespace App\Models;

use App\Enums\BenefitType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingSnapshot extends Model
{
    protected $fillable = [
        'transaction_id',
        'subtotal_normal',
        'discount_total',
        'grand_total',
        'benefit_type',
        'benefit_description',
        'rule_snapshot',
        'snapshotted_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_normal' => 'integer',
            'discount_total' => 'integer',
            'grand_total' => 'integer',
            'benefit_type' => BenefitType::class,
            'rule_snapshot' => 'array',
            'snapshotted_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
