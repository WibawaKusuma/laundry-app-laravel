<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'legacy_id',
        'invoice_code',
        'customer_id',
        'user_id',
        'payment_method_id',
        'status',
        'payment_status',
        'received_at',
        'deadline_at',
        'completed_at',
        'paid_at',
        'picked_up_at',
        'cancelled_by',
        'cancelled_at',
        'cancel_reason',
        'points_awarded_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'payment_status' => PaymentStatus::class,
            'received_at' => 'datetime',
            'deadline_at' => 'datetime',
            'completed_at' => 'datetime',
            'paid_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'points_awarded_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function activeItems(): HasMany
    {
        return $this->items()->where('is_cancelled', false);
    }

    public function billingSnapshot(): HasOne
    {
        return $this->hasOne(BillingSnapshot::class);
    }

    public function appliedPromotions(): HasMany
    {
        return $this->hasMany(AppliedPromotion::class);
    }

    public function pointLedgerEntries(): HasMany
    {
        return $this->hasMany(MemberPointLedger::class);
    }
}
