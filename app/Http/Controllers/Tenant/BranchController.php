<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\BranchRequest;
use App\Http\Requests\Tenant\SwitchBranchRequest;
use App\Support\PlanRegistry;
use App\Support\TenantFeature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    /**
     * Tampilan daftar cabang dan pemakaian kuota paket SaaS.
     */
    public function index(Request $request): Response
    {
        $branches = DB::table('branches')
            ->leftJoin('users', 'branches.id', '=', 'users.branch_id')
            ->select('branches.*', DB::raw('COUNT(users.id) as staff_count'))
            ->groupBy('branches.id')
            ->orderBy('branches.id')
            ->get();

        $maxBranches = PlanRegistry::maxBranches();
        $activeCount = DB::table('branches')->where('is_active', true)->count();
        $totalStaff = (int) DB::table('users')->count();
        $activeBranchId = (int) (session('active_branch_id') ?: $request->user()?->branch_id ?: DB::table('branches')->first()?->id);

        return Inertia::render('Branches/Index', [
            'branches' => $branches,
            'active_branch_id' => $activeBranchId,
            'plan_info' => [
                'plan' => tenant('plan') ?: 'starter',
                'max_branches' => $maxBranches,
                'active_count' => $activeCount,
                'total_staff' => $totalStaff,
                'can_add' => $activeCount < $maxBranches,
            ],
        ]);
    }

    /**
     * Tambah cabang baru dengan validasi batas kuota paket langganan.
     */
    public function store(Request $request): RedirectResponse
    {
        $maxBranches = PlanRegistry::maxBranches();
        $activeCount = DB::table('branches')->where('is_active', true)->count();
        if ($activeCount >= $maxBranches) {
            $plan = PlanRegistry::forCurrentTenant()['name'] ?? 'Starter';
            return back()->with('error', "Batas cabang tercapai! Paket {$plan} hanya mengizinkan {$maxBranches} cabang aktif.");
        }

        $validated = $request instanceof BranchRequest ? $request->validated() : $request->validate((new BranchRequest())->rules());
        $slug = $this->generateSlug($validated['name']);

        DB::table('branches')->insert([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        TenantFeature::clearCache();

        return back()->with('success', "Cabang '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Perbarui data profil cabang.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request instanceof BranchRequest ? $request->validated() : $request->validate((new BranchRequest())->rules());
        $existing = DB::table('branches')->where('id', $id)->first();
        $wantsActive = (bool) ($validated['is_active'] ?? true);

        if ($existing && !$existing->is_active && $wantsActive) {
            $maxBranches = PlanRegistry::maxBranches();
            $activeCount = DB::table('branches')->where('is_active', true)->count();
            if ($activeCount >= $maxBranches) {
                $plan = PlanRegistry::forCurrentTenant()['name'] ?? 'Starter';
                return back()->with('error', "Batas cabang aktif tercapai! Paket {$plan} maksimal {$maxBranches} cabang.");
            }
        }

        DB::table('branches')->where('id', $id)->update([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => $wantsActive,
            'updated_at' => now(),
        ]);

        TenantFeature::clearCache();

        return back()->with('success', 'Data cabang berhasil diperbarui.');
    }

    /**
     * Ganti cabang aktif untuk akun Owner.
     */
    public function switch(Request $request): RedirectResponse
    {
        $validated = $request instanceof SwitchBranchRequest
            ? $request->validated()
            : $request->validate((new SwitchBranchRequest())->rules());
        if ($request->user() && !$request->user()->isOwner()) {
            return back()->with('error', 'Hanya Owner yang dapat mengganti cabang aktif secara bebas.');
        }

        session(['active_branch_id' => (int) $validated['branch_id']]);
        $branch = DB::table('branches')->where('id', $validated['branch_id'])->first();

        return back()->with('success', "Beralih ke outlet '{$branch->name}'.");
    }

    /**
     * Generate unique slug for branch.
     */
    private function generateSlug(string $name): string
    {
        $slug = Str::slug($name);
        return DB::table('branches')->where('slug', $slug)->exists() ? $slug . '-' . Str::random(4) : $slug;
    }
}
