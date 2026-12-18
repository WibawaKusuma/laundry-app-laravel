<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use BelongsToBranch;

    protected $table = 'transactions';

    protected $fillable = [
        'branch_id',
        'invoice_code',
        'idempotency_key',
        'customer_id',
        'customer_type',
        'customer_name_snapshot',
        'customer_phone_snapshot',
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
        'promo_name_snapshot',
        'grand_total',
        'paid_amount',
        'change_amount',
        'remaining_balance',
    ];

    protected $casts = [
        'entry_date' => 'datetime',
        'deadline' => 'datetime',
        'completion_date' => 'datetime',
        'pickup_date' => 'datetime',
        'payment_date' => 'datetime',
        'cancelled_at' => 'datetime',
        'subtotal_normal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
        'total_pieces' => 'integer',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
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

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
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
}
