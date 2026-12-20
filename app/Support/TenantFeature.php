<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TenantFeature
{
    private const FEATURE_MAP = [
        'points' => ['key' => 'enable_point_system', 'default' => false],
        'expenses' => ['key' => 'enable_expenses', 'default' => true],
        'whatsapp_auto' => ['key' => 'enable_whatsapp_gateway', 'default' => false],
    ];

    /** @var array<string, array<string, mixed>> */
    private static array $configCache = [];

    /** @var array<string, Collection> */
    private static array $branchCache = [];

    /**
     * Ambil seluruh konfigurasi tenant dengan memoization per-tenant dalam request.
     */
    public static function configs(): array
    {
        $tenantKey = (string) (tenant('id') ?: 'default');
        if (isset(self::$configCache[$tenantKey])) {
            return self::$configCache[$tenantKey];
        }

        try {
            return self::$configCache[$tenantKey] = DB::table('configs')->pluck('value', 'key')->toArray();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Ambil daftar cabang aktif tenant dengan memoization per-tenant dalam request.
     */
    public static function branches(): Collection
    {
        $tenantKey = (string) (tenant('id') ?: 'default');
        if (isset(self::$branchCache[$tenantKey])) {
            return self::$branchCache[$tenantKey];
        }

        try {
            return self::$branchCache[$tenantKey] = DB::table('branches')->where('is_active', true)->orderBy('name')->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    public static function isEnabled(string $feature): bool
    {
        if (function_exists('tenant') && tenant() && array_key_exists($feature, PlanRegistry::ALL_FEATURES) && !PlanRegistry::allowsFeature($feature)) {
            return false;
        }

        $spec = self::FEATURE_MAP[$feature] ?? null;
        $key = $spec ? $spec['key'] : $feature;
        $default = $spec ? $spec['default'] : false;

        $configs = self::configs();
        if (!array_key_exists($key, $configs)) {
            return $default;
        }

        return in_array(strtolower((string) $configs[$key]), ['1', 'true', 'yes', 'on'], true);
    }

    public static function all(): array
    {
        return [
            'points' => self::isEnabled('points'),
            'expenses' => self::isEnabled('expenses'),
            'whatsapp_auto' => self::isEnabled('whatsapp_auto'),
        ];
    }

    public static function clearCache(): void
    {
        $tenantKey = (string) (tenant('id') ?: 'default');
        unset(self::$configCache[$tenantKey], self::$branchCache[$tenantKey]);
    }
}
