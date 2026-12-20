<?php

declare(strict_types=1);

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use App\Support\PlanRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::orderBy('sort_order')->orderBy('id')->get();
        $tenantCounts = Tenant::selectRaw('plan, COUNT(*) as total')
            ->groupBy('plan')
            ->pluck('total', 'plan');

        return Inertia::render('Central/Plans/Index', [
            'plans' => $plans->map(fn ($p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
                'description' => $p->description,
                'price_monthly' => (float) $p->price_monthly,
                'max_branches' => $p->max_branches,
                'max_users' => $p->max_users,
                'allowed_modules' => $p->allowed_modules ?? [],
                'allowed_features' => $p->allowed_features ?? [],
                'is_active' => $p->is_active,
                'sort_order' => $p->sort_order,
                'tenants_count' => (int) ($tenantCounts[$p->code] ?? 0),
            ]),
            'available_modules' => collect(PlanRegistry::ALL_MODULES)
                ->map(fn ($label, $code) => ['code' => $code, 'label' => $label])
                ->values(),
            'available_features' => collect(PlanRegistry::ALL_FEATURES)
                ->map(fn ($label, $code) => ['code' => $code, 'label' => $label])
                ->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePlan($request);
        $code = strtolower(trim($validated['code']));

        Plan::create([
            'code' => $code,
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'price_monthly' => $validated['price_monthly'],
            'max_branches' => $validated['max_branches'],
            'max_users' => $validated['max_users'],
            'allowed_modules' => array_values($validated['allowed_modules'] ?? []),
            'allowed_features' => array_values($validated['allowed_features'] ?? []),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        PlanRegistry::clearCache();

        return back()->with('success', "Paket '{$validated['name']}' berhasil dibuat.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $plan = Plan::findOrFail($id);
        $validated = $this->validatePlan($request, $plan->id);

        $plan->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'price_monthly' => $validated['price_monthly'],
            'max_branches' => $validated['max_branches'],
            'max_users' => $validated['max_users'],
            'allowed_modules' => array_values($validated['allowed_modules'] ?? []),
            'allowed_features' => array_values($validated['allowed_features'] ?? []),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        Tenant::where('plan', $plan->code)->update(['max_branches' => (int) $validated['max_branches']]);
        PlanRegistry::clearCache();

        return back()->with('success', "Paket '{$plan->name}' berhasil diperbarui dan diterapkan ke seluruh tenant.");
    }

    public function destroy(int $id): RedirectResponse
    {
        $plan = Plan::findOrFail($id);
        $inUse = Tenant::where('plan', $plan->code)->count();
        if ($inUse > 0) {
            return back()->with('error', "Paket '{$plan->name}' tidak dapat dihapus karena masih digunakan oleh {$inUse} tenant.");
        }

        $plan->delete();
        PlanRegistry::clearCache();

        return back()->with('success', "Paket '{$plan->name}' berhasil dihapus.");
    }

    private function validatePlan(Request $request, ?int $ignoreId = null): array
    {
        $moduleKeys = array_keys(PlanRegistry::ALL_MODULES);
        $featureKeys = array_keys(PlanRegistry::ALL_FEATURES);

        return $request->validate([
            'code' => $ignoreId ? 'nullable' : ['required', 'alpha_dash', 'max:50', Rule::unique('plans', 'code')->ignore($ignoreId)],
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'price_monthly' => 'required|numeric|min:0',
            'max_branches' => 'required|integer|min:1|max:9999',
            'max_users' => 'required|integer|min:1|max:9999',
            'allowed_modules' => 'required|array|min:1',
            'allowed_modules.*' => ['string', Rule::in($moduleKeys)],
            'allowed_features' => 'nullable|array',
            'allowed_features.*' => ['string', Rule::in($featureKeys)],
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);
    }
}
