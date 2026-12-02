<?php

namespace App\Models;

use App\Traits\BelongsToBranch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToBranch;

    protected $table = 'customers';

    protected $fillable = [
        'branch_id',
        'name',
        'phone',
        'address',
        'customer_type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Helper untuk format nomor WhatsApp standar internasional (628...)
     */
    public function getWhatsappNumberAttribute(): ?string
    {
        if (!$this->phone) return null;
        $num = preg_replace('/[^0-9]/', '', $this->phone);
        if (str_starts_with($num, '0')) {
            $num = '62' . substr($num, 1);
        } elseif (str_starts_with($num, '8')) {
            $num = '62' . $num;
        }
        return $num;
    }
}
