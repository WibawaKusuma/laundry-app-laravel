<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'branch_id',
        'processing_branch_id',
        'invoice_code',
        'customer_id',
        'customer_type',
        'entry_date',
        'deadline',
        'completion_date',
        'pickup_date',
        'payment_date',
        'payment_status',
        'status',
        'rack_location',
        'perfume_name',
        'total_pieces',
        'payment_method_id',
        'cashier_id',
        'cancel_reason',
        'cancelled_at',
        'cancelled_by',
        'subtotal_normal',
        'discount_total',
        'grand_total',
        'paid_amount',
        'remaining_balance',
        'benefit_type',
        'benefit_description',
        'locked_promo_type',
        'locked_promo_min_qty',
        'locked_promo_free_qty',
        'locked_promo_unit',
        'locked_promo_label',
        'locked_reward_points_used',
        'locked_reward_free_qty',
        'snapshot_calculated_at',
    ];

    protected $casts = [
        'entry_date' => 'datetime',
        'deadline' => 'datetime',
        'completion_date' => 'datetime',
        'pickup_date' => 'datetime',
        'payment_date' => 'datetime',
        'cancelled_at' => 'datetime',
        'snapshot_calculated_at' => 'datetime',
        'subtotal_normal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'locked_promo_min_qty' => 'decimal:2',
        'locked_promo_free_qty' => 'decimal:2',
        'locked_reward_free_qty' => 'decimal:2',
        'locked_reward_points_used' => 'integer',
        'total_pieces' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function processingBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'processing_branch_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class, 'transaction_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TransactionPayment::class, 'transaction_id')->orderBy('paid_at', 'asc');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class, 'transaction_id')->orderBy('created_at', 'asc');
    }

    public function pointLedgers(): HasMany
    {
        return $this->hasMany(PointLedger::class, 'transaction_id');
    }

    public function scopeForBranch($query, $branchId)
    {
        if ($branchId) {
            return $query->where('branch_id', $branchId);
        }
        return $query;
    }
}
