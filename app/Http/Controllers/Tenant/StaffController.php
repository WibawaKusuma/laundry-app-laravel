<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StaffRequest;
use App\Models\User;
use App\Support\PlanRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    /**
     * Tampilan daftar karyawan, penugasan cabang, dan hak akses modul.
     */
    public function index(): Response
    {
        $staff = User::with('branch')->orderBy('id')->get()->map(fn ($u) => [
            'id' => $u->id,
            'branch_id' => $u->branch_id,
            'name' => $u->name,
            'username' => $u->username,
            'role' => $u->role,
            'pin' => $u->pin,
            'is_active' => $u->is_active,
            'branch' => $u->branch,
            'permissions' => $u->getPermissionCodes(),
        ]);

        $maxUsers = PlanRegistry::maxUsers();
        $activeUsers = $staff->where('is_active', true)->count();
        $allowedModules = PlanRegistry::allowedModules();

        return Inertia::render('Staff/Index', [
            'staff' => $staff,
            'summary' => [
                'total' => $staff->count(),
                'active' => $activeUsers,
                'max_users' => $maxUsers,
                'can_add' => $activeUsers < $maxUsers,
                'kasir' => $staff->where('role', 'kasir')->count(),
                'admin' => $staff->where('role', 'admin_cabang')->count(),
                'produksi' => $staff->where('role', 'produksi')->count(),
            ],
            'branches' => DB::table('branches')->where('is_active', true)->orderBy('name')->get(),
            'modules' => DB::table('modules')->whereIn('code', $allowedModules)->orderBy('sort_order')->get(),
            'roles' => [
                ['value' => 'owner', 'label' => 'Owner (Akses Penuh Semua Cabang)'],
                ['value' => 'admin_cabang', 'label' => 'Admin Cabang (Manajer Outlet)'],
                ['value' => 'kasir', 'label' => 'Kasir (POS & Penerimaan Pembayaran)'],
                ['value' => 'produksi', 'label' => 'Bagian Produksi (Alur Cuci/Setrika Saja)'],
                ['value' => 'custom', 'label' => 'Custom (Hak Akses Ditentukan Khusus)'],
            ],
        ]);
    }

    /**
     * Tambah karyawan / operator baru dengan izin modul granular.
     */
    public function store(Request $request): RedirectResponse
    {
        $maxUsers = PlanRegistry::maxUsers();
        $activeUsers = User::where('is_active', true)->count();
        if ($activeUsers >= $maxUsers) {
            $plan = PlanRegistry::forCurrentTenant()['name'] ?? 'Starter';
            return back()->with('error', "Kuota karyawan tercapai! Paket {$plan} hanya mengizinkan maksimal {$maxUsers} user aktif.");
        }

        $validated = $request instanceof StaffRequest ? $request->validated() : $request->validate((new StaffRequest())->rules());

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'branch_id' => $validated['role'] === 'owner' ? null : ($validated['branch_id'] ?? null),
            'pin' => !empty($validated['pin']) ? trim($validated['pin']) : null,
            'is_active' => true,
        ]);

        $this->syncPermissions($user->id, $validated['permissions'] ?? []);

        return back()->with('success', "Akun '{$validated['name']}' berhasil dibuat dengan hak akses modul.");
    }

    /**
     * Perbarui data profil, peran, dan izin akses modul karyawan.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $validated = $request instanceof StaffRequest ? $request->validated() : $request->validate((new StaffRequest())->rules());

        $user->name = trim($validated['name']);
        $user->username = strtolower(trim($validated['username']));
        $user->role = $validated['role'];
        $user->branch_id = $validated['role'] === 'owner' ? null : ($validated['branch_id'] ?? null);
        $user->pin = !empty($validated['pin']) ? trim($validated['pin']) : null;
        if (isset($validated['is_active'])) $user->is_active = (bool) $validated['is_active'];
        if (!empty($validated['password'])) $user->password = Hash::make($validated['password']);
        $user->save();

        $this->syncPermissions($user->id, $validated['permissions'] ?? []);

        return back()->with('success', "Data karyawan '{$user->name}' berhasil diperbarui.");
    }

    /**
     * Aktifkan / Nonaktifkan akses karyawan.
     */
    public function toggleActive(Request $request, int $id): RedirectResponse
    {
        if ($request->user() && $request->user()->id === $id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user = User::findOrFail($id);
        if (!$user->is_active) {
            $maxUsers = PlanRegistry::maxUsers();
            $activeUsers = User::where('is_active', true)->count();
            if ($activeUsers >= $maxUsers) {
                $plan = PlanRegistry::forCurrentTenant()['name'] ?? 'Starter';
                return back()->with('error', "Kuota karyawan tercapai! Paket {$plan} maksimal {$maxUsers} user aktif.");
            }
        }

        $user->is_active = !$user->is_active;
        $user->save();

        return back()->with('success', "Status akun '{$user->name}' berhasil diperbarui.");
    }

    /**
     * Sinkronisasi relasi hak akses user ke tabel user_permissions.
     */
    private function syncPermissions(int $userId, array $permissions): void
    {
        DB::table('user_permissions')->where('user_id', $userId)->delete();

        $inserts = array_map(fn ($code) => [
            'user_id' => $userId,
            'module_code' => $code,
            'created_at' => now(),
        ], array_unique($permissions));

        if (!empty($inserts)) {
            DB::table('user_permissions')->insert($inserts);
        }
    }
}