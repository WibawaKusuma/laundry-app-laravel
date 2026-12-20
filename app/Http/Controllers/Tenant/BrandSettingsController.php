<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\BrandSettingsRequest;
use App\Services\ActivityLogger;
use App\Support\PlanRegistry;
use App\Support\TenantFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BrandSettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Settings/Brand', [
            'configs' => TenantFeature::configs(),
            'plan' => PlanRegistry::forCurrentTenant(),
            'subscription' => PlanRegistry::subscriptionStatus(),
        ]);
    }

    public function update(BrandSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $companyName = trim($validated['company_name']);

        $updates = [
            'company_name' => $companyName,
            'receipt_footer' => trim((string) ($validated['receipt_footer'] ?? '')),
            'enable_expenses' => (PlanRegistry::allowsFeature('expenses') && ($validated['enable_expenses'] ?? false)) ? '1' : '0',
            'enable_point_system' => (PlanRegistry::allowsFeature('points') && ($validated['enable_point_system'] ?? false)) ? '1' : '0',
        ];

        if ($request->hasFile('logo')) {
            $tenantId = (string) (tenant('id') ?: 'default');
            $path = $request->file('logo')->store("tenant-logos/{$tenantId}", 'public');
            $updates['brand_logo_url'] = Storage::disk('public')->url($path);
        }

        foreach ($updates as $key => $val) {
            DB::table('configs')->updateOrInsert(['key' => $key], ['value' => $val, 'updated_at' => now()]);
        }

        if (function_exists('tenant') && tenant()) {
            tenant()->update(['name' => $companyName]);
        }

        TenantFeature::clearCache();
        ActivityLogger::log('settings.brand_updated', "Memperbarui profil brand '{$companyName}' dan saklar fitur.", 'Config', null);

        return back()->with('success', 'Profil brand dan pengaturan toko berhasil disimpan.');
    }
}
