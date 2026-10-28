<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    protected $table = 'transaction_details';

    protected $fillable = [
        'transaction_id',
        'package_id',
        'qty',
        'qty_actual',
        'qty_free',
        'qty_charged',
        'price',
        'discount_amount',
        'subtotal',
        'piece_count',
        'customer_notes',
        'is_cancelled',
    ];

    protected $casts = [
        'qty' => 'decimal:2',
        'qty_actual' => 'decimal:2',
        'qty_free' => 'decimal:2',
        'qty_charged' => 'decimal:2',
        'price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'piece_count' => 'integer',
        'is_cancelled' => 'boolean',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }
}
