<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        $maxBranches = (int) (tenant('max_branches') ?: 1);
        $activeCount = DB::table('branches')->where('is_active', true)->count();
        $plan = tenant('plan') ?: 'starter';

        return Inertia::render('Branches/Index', [
            'branches' => $branches,
            'plan_info' => [
                'plan' => $plan,
                'max_branches' => $maxBranches,
                'active_count' => $activeCount,
                'can_add' => $activeCount < $maxBranches,
            ],
        ]);
    }

    /**
     * Tambah cabang baru dengan validasi batas kuota paket langganan.
     */
    public function store(Request $request): RedirectResponse
    {
        $maxBranches = (int) (tenant('max_branches') ?: 1);
        $activeCount = DB::table('branches')->where('is_active', true)->count();
        $plan = ucfirst((string) (tenant('plan') ?: 'starter'));

        if ($activeCount >= $maxBranches) {
            return back()->with('error', "Batas cabang tercapai! Paket {$plan} hanya mengizinkan maksimal {$maxBranches} cabang aktif. Silakan upgrade paket ke Bisnis / Enterprise.");
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
        ]);

        $slug = Str::slug($validated['name']);
        if (DB::table('branches')->where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(4);
        }

        DB::table('branches')->insert([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', "Cabang '{$validated['name']}' berhasil ditambahkan.");
    }

    /**
     * Perbarui data profil cabang.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        DB::table('branches')->where('id', $id)->update([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Data cabang berhasil diperbarui.');
    }

    /**
     * Ganti cabang aktif untuk akun Owner.
     */
    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
        ]);

        $user = $request->user();
        if ($user && !$user->isOwner()) {
            return back()->with('error', 'Hanya Owner yang dapat mengganti cabang aktif secara bebas.');
        }

        session(['active_branch_id' => (int) $validated['branch_id']]);
        $branch = DB::table('branches')->where('id', $validated['branch_id'])->first();

        return back()->with('success', "Beralih ke outlet '{$branch->name}'.");
    }
}
