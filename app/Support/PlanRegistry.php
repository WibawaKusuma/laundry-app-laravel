<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Plan;
use App\Models\Tenant;
use Carbon\Carbon;

class PlanRegistry
{
    public const ALL_MODULES = [
        'pos' => 'Kasir POS',
        'orders' => 'Pelacakan Order',
        'customers' => 'Data Pelanggan',
        'packages' => 'Paket Layanan',
        'shifts' => 'Shift Kasir',
        'expenses' => 'Pengeluaran Operasional',
        'reports' => 'Laporan Keuangan',
        'branches' => 'Kelola Cabang',
        'staff' => 'Karyawan & Akses',
        'settings' => 'Pengaturan Layanan & Brand',
    ];

    public const ALL_FEATURES = [
        'expenses' => 'Modul Pengeluaran',
        'points' => 'Poin Member & Reward',
        'whatsapp_auto' => 'WhatsApp Gateway Otomatis',
    ];

    private const FALLBACK_PLANS = [
        'starter' => [
            'code' => 'starter',
            'name' => 'Starter',
            'price_monthly' => 50000,
            'max_branches' => 1,
            'max_users' => 3,
            'allowed_modules' => ['pos', 'orders', 'customers', 'packages', 'shifts', 'staff', 'settings'],
            'allowed_features' => [],
        ],
        'bisnis' => [
            'code' => 'bisnis',
            'name' => 'Bisnis',
            'price_monthly' => 100000,
            'max_branches' => 3,
            'max_users' => 15,
            'allowed_modules' => ['pos', 'orders', 'customers', 'packages', 'shifts', 'expenses', 'reports', 'branches', 'staff', 'settings'],
            'allowed_features' => ['expenses'],
        ],
        'enterprise' => [
            'code' => 'enterprise',
            'name' => 'Enterprise',
            'price_monthly' => 250000,
            'max_branches' => 9999,
            'max_users' => 9999,
            'allowed_modules' => ['pos', 'orders', 'customers', 'packages', 'shifts', 'expenses', 'reports', 'branches', 'staff', 'settings'],
            'allowed_features' => ['expenses', 'points', 'whatsapp_auto'],
        ],
    ];

    /** @var array<string, array<string, mixed>> */
    private static array $cache = [];

    public static function forCode(?string $planCode): array
    {
        $code = strtolower(trim((string) ($planCode ?: 'starter')));
        if (isset(self::$cache[$code])) {
            return self::$cache[$code];
        }

        try {
            $plan = Plan::where('code', $code)->first();
            if ($plan) {
                return self::$cache[$code] = [
                    'code' => $plan->code,
                    'name' => $plan->name,
                    'price_monthly' => (float) $plan->price_monthly,
                    'max_branches' => (int) $plan->max_branches,
                    'max_users' => (int) $plan->max_users,
                    'allowed_modules' => array_values($plan->allowed_modules ?? []),
                    'allowed_features' => array_values($plan->allowed_features ?? []),
                ];
            }
        } catch (\Throwable) {
            // Fallback when central plans table is not yet available
        }

        return self::$cache[$code] = self::FALLBACK_PLANS[$code] ?? self::FALLBACK_PLANS['starter'];
    }

    public static function forCurrentTenant(): array
    {
        if (!function_exists('tenant') || !tenant()) {
            return self::FALLBACK_PLANS['enterprise'];
        }

        return self::forCode((string) tenant('plan'));
    }

    public static function maxBranches(): int
    {
        $plan = self::forCurrentTenant();
        $tenantOverride = function_exists('tenant') && tenant() ? tenant('max_branches') : null;
        return (int) ($plan['max_branches'] ?: ($tenantOverride ?: 1));
    }

    public static function maxUsers(): int
    {
        $plan = self::forCurrentTenant();
        return (int) ($plan['max_users'] ?: 3);
    }

    public static function allowedModules(): array
    {
        return self::forCurrentTenant()['allowed_modules'] ?? array_keys(self::ALL_MODULES);
    }

    public static function allowedFeatures(): array
    {
        return self::forCurrentTenant()['allowed_features'] ?? [];
    }

    public static function allowsModule(string $module): bool
    {
        return in_array($module, self::allowedModules(), true);
    }

    public static function allowsFeature(string $feature): bool
    {
        return in_array($feature, self::allowedFeatures(), true);
    }

    public static function subscriptionStatus(?Tenant $targetTenant = null): array
    {
        $t = $targetTenant ?? (function_exists('tenant') ? tenant() : null);
        if (!$t || !$t->subscription_expires_at) {
            return [
                'status' => 'active',
                'expires_at' => null,
                'days_remaining' => null,
                'is_expired' => false,
                'is_expiring_soon' => false,
            ];
        }

        $expiresAt = Carbon::parse($t->subscription_expires_at)->endOfDay();
        $now = Carbon::now();
        $isExpired = $now->greaterThan($expiresAt);
        $daysRemaining = (int) $now->startOfDay()->diffInDays($expiresAt->copy()->startOfDay(), false);
        $isExpiringSoon = !$isExpired && $daysRemaining <= 14;

        return [
            'status' => $isExpired ? 'expired' : ($isExpiringSoon ? 'expiring_soon' : 'active'),
            'expires_at' => $expiresAt->toDateString(),
            'days_remaining' => $daysRemaining,
            'is_expired' => $isExpired,
            'is_expiring_soon' => $isExpiringSoon,
        ];
    }

    public static function clearCache(): void
    {
        self::$cache = [];
    }
}
