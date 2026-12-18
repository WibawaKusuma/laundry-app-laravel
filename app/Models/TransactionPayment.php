<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionPayment extends Model
{
    use BelongsToBranch;

    protected $table = 'transaction_payments';

    protected $fillable = [
        'transaction_id',
        'idempotency_key',
        'branch_id',
        'cash_shift_id',
        'cashier_id',
        'payment_type',
        'amount',
        'tendered',
        'change_due',
        'payment_method_id',
        'payment_method_name_snapshot',
        'reference_number',
        'notes',
        'is_void',
        'voided_at',
        'voided_by',
        'void_reason',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'tendered' => 'decimal:2',
        'change_due' => 'decimal:2',
        'is_void' => 'boolean',
        'voided_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cashShift(): BelongsTo
    {
        return $this->belongsTo(CashShift::class, 'cash_shift_id');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    public function voidedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
