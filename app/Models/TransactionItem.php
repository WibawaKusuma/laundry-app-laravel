<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    protected $fillable = [
        'legacy_id',
        'transaction_id',
        'laundry_package_id',
        'cancelled_by',
        'package_name',
        'service_category_name',
        'service_type_name',
        'unit_name',
        'unit_code',
        'qty',
        'unit_price',
        'subtotal',
        'metadata',
        'customer_notes',
        'is_cancelled',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'unit_price' => 'integer',
            'subtotal' => 'integer',
            'metadata' => 'array',
            'is_cancelled' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(LaundryPackage::class, 'laundry_package_id');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
