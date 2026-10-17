<?php

namespace App\Http\Controllers\Central;

use App\Actions\Central\ProvisionTenantAction;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    /**
     * Tampilan daftar seluruh brand tenant dan status domain.
     */
    public function index(): Response
    {
        $tenants = Tenant::with('domains')->orderBy('created_at', 'desc')->get();

        return Inertia::render('Central/Tenants/Index', [
            'tenants' => $tenants,
            'plans' => [
                ['value' => 'starter', 'label' => 'Starter (1 Cabang - Rp 50.000/bln)', 'max' => 1],
                ['value' => 'bisnis', 'label' => 'Bisnis (3 Cabang - Rp 100.000/bln)', 'max' => 3],
                ['value' => 'enterprise', 'label' => 'Enterprise (Unlimited - Rp 250.000/bln)', 'max' => 9999],
            ],
        ]);
    }

    /**
     * Provisioning brand laundry baru (Auto-Create PostgreSQL DB, Migrations & Seeder).
     */
    public function store(Request $request, ProvisionTenantAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => 'required|string|max:100',
            'slug' => 'required|alpha_dash|max:50|unique:tenants,id',
            'domain' => 'required|string|max:100|unique:domains,domain',
            'plan' => 'required|in:starter,bisnis,enterprise',
            'owner_name' => 'required|string|max:100',
            'owner_username' => 'required|string|max:50',
            'owner_password' => 'required|string|min:6',
        ]);

        $tenant = $action->execute($validated);

        return back()->with('success', "Brand '{$tenant->name}' berhasil dibuat & database siap digunakan!");
    }

    /**
     * Tangguhkan (Suspend) atau Aktifkan kembali langganan tenant.
     */
    public function toggleActive(string $id): RedirectResponse
    {
        $tenant = Tenant::findOrFail($id);
        $tenant->is_active = !$tenant->is_active;
        $tenant->save();

        $statusText = $tenant->is_active ? 'diaktifkan' : 'ditangguhkan (suspended)';
        return back()->with('success', "Tenant '{$tenant->name}' berhasil {$statusText}.");
    }

    /**
     * Perbarui paket langganan tenant (Upgrade / Downgrade).
     */
    public function updatePlan(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => 'required|in:starter,bisnis,enterprise',
        ]);

        $tenant = Tenant::findOrFail($id);
        $tenant->plan = $validated['plan'];
        $tenant->max_branches = match ($validated['plan']) {
            'enterprise' => 9999,
            'bisnis' => 3,
            default => 1,
        };
        $tenant->save();

        return back()->with('success', "Paket tenant '{$tenant->name}' berhasil diperbarui menjadi " . strtoupper($validated['plan']));
    }
}