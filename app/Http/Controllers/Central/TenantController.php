<?php

namespace App\Http\Controllers\Central;

use App\Actions\Central\ProvisionTenantAction;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\PlanRegistry;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    /**
     * Tampilan daftar seluruh brand tenant dan status domain.
     */
    public function index(): Response
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $tenants = Tenant::with('domains')->orderBy('created_at', 'desc')->get()->map(function ($t) {
            $branchesCount = 0;
            $usersCount = 0;
            try {
                $t->run(function () use (&$branchesCount, &$usersCount) {
                    $branchesCount = DB::table('branches')->where('is_active', true)->count();
                    $usersCount = DB::table('users')->where('is_active', true)->count();
                });
            } catch (\Throwable) {
            }

            $planMeta = PlanRegistry::forCode($t->plan);
            return [
                'id' => $t->id,
                'name' => $t->name,
                'plan' => $t->plan,
                'plan_name' => $planMeta['name'] ?? strtoupper((string) $t->plan),
                'max_branches' => (int) ($planMeta['max_branches'] ?? $t->max_branches),
                'max_users' => (int) ($planMeta['max_users'] ?? 3),
                'branches_count' => $branchesCount,
                'users_count' => $usersCount,
                'is_active' => (bool) $t->is_active,
                'subscription_expires_at' => $t->subscription_expires_at ? Carbon::parse($t->subscription_expires_at)->toDateString() : null,
                'subscription_status' => PlanRegistry::subscriptionStatus($t),
                'domains' => $t->domains,
                'created_at' => $t->created_at,
            ];
        });

        return Inertia::render('Central/Tenants/Index', [
            'tenants' => $tenants,
            'plans' => $plans->map(fn ($p) => [
                'value' => $p->code,
                'label' => sprintf('%s (%s Cabang · %s User · Rp %s/bln)', $p->name, $p->max_branches >= 9999 ? 'Unlimited' : $p->max_branches, $p->max_users >= 9999 ? 'Unlimited' : $p->max_users, number_format((float) $p->price_monthly, 0, ',', '.')),
                'max' => $p->max_branches,
            ]),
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
            'plan' => ['required', 'string', Rule::exists('plans', 'code')->where('is_active', true)],
            'duration' => 'nullable|in:trial_14,1_month,3_months,6_months,12_months',
            'owner_name' => 'required|string|max:100',
            'owner_username' => 'required|string|max:50',
            'owner_password' => 'required|string|min:6',
        ]);

        $tenant = $action->execute($validated);

        return back()->with('success', "Brand '{$tenant->name}' berhasil dibuat & database siap digunakan!")
            ->with('provisioned_credentials', [
                'brand_name' => $tenant->name,
                'domain' => strtolower(trim($validated['domain'])),
                'plan' => strtoupper($tenant->plan),
                'expires_at' => Carbon::parse($tenant->subscription_expires_at)->toDateString(),
                'username' => strtolower(trim($validated['owner_username'])),
                'password' => $validated['owner_password'],
            ]);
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
            'plan' => ['required', 'string', Rule::exists('plans', 'code')->where('is_active', true)],
        ]);

        $planMeta = PlanRegistry::forCode($validated['plan']);
        $tenant = Tenant::findOrFail($id);
        $tenant->plan = $validated['plan'];
        $tenant->max_branches = (int) ($planMeta['max_branches'] ?? 1);
        $tenant->save();

        return back()->with('success', "Paket tenant '{$tenant->name}' berhasil diperbarui menjadi {$planMeta['name']}.");
    }

    /**
     * Perpanjang masa aktif langganan tenant.
     */
    public function extendSubscription(Request $request, string $id): RedirectResponse
    {
        $validated = $request->validate([
            'months' => 'nullable|integer|min:1|max:36',
            'expires_at' => 'nullable|date',
        ]);

        $tenant = Tenant::findOrFail($id);

        if (!empty($validated['expires_at'])) {
            $tenant->subscription_expires_at = Carbon::parse($validated['expires_at'])->endOfDay();
        } else {
            $months = (int) ($validated['months'] ?? 1);
            $base = ($tenant->subscription_expires_at && Carbon::parse($tenant->subscription_expires_at)->isFuture())
                ? Carbon::parse($tenant->subscription_expires_at)
                : now();
            $tenant->subscription_expires_at = $base->addMonths($months);
        }

        $tenant->save();

        return back()->with('success', "Masa aktif '{$tenant->name}' diperpanjang hingga " . Carbon::parse($tenant->subscription_expires_at)->format('d M Y') . '.');
    }
}