<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointLedger extends Model
{
    protected $table = 'point_ledger';

    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'transaction_id',
        'type',
        'delta',
        'balance_after',
        'description',
        'created_by',
        'created_at',
    ];

    protected $casts = [
        'delta' => 'integer',
        'balance_after' => 'integer',
        'created_at' => 'datetime',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
