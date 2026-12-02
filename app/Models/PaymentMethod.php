<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PaymentMethod extends Model
{
    protected $table = 'payment_methods';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'is_cash',
        'is_active',
    ];

    protected $casts = [
        'is_cash' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Return IDs of payment methods flagged as cash (with safe fallback if column not yet migrated).
     *
     * @return array<int, int>
     */
    public static function cashMethodIds(): array
    {
        $ids = DB::table('payment_methods')
            ->where('is_cash', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (!empty($ids)) {
            return $ids;
        }

        $fallback = DB::table('payment_methods')
            ->whereIn(DB::raw('LOWER(TRIM(name))'), ['cash', 'tunai'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return !empty($fallback) ? $fallback : [1];
    }

    /**
     * Check whether a given payment method ID is a cash method.
     */
    public static function isCashMethod(int $paymentMethodId): bool
    {
        return in_array($paymentMethodId, self::cashMethodIds(), true);
    }
}
