<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    /**
     * Tampilan daftar karyawan dan penugasan cabang.
     */
    public function index(Request $request): Response
    {
        $staff = User::with('branch')
            ->select('id', 'branch_id', 'name', 'username', 'email', 'role', 'pin', 'is_active', 'created_at')
            ->orderBy('id')
            ->get();

        $branches = DB::table('branches')->where('is_active', true)->orderBy('name')->get();
        $roles = [
            ['value' => 'owner', 'label' => 'Owner (Akses Penuh Semua Cabang)'],
            ['value' => 'admin_cabang', 'label' => 'Admin Cabang (Manajer Outlet)'],
            ['value' => 'kasir', 'label' => 'Kasir (POS & Penerimaan Pembayaran)'],
            ['value' => 'produksi', 'label' => 'Bagian Produksi (Alur Cuci/Setrika Saja)'],
        ];

        return Inertia::render('Staff/Index', [
            'staff' => $staff,
            'branches' => $branches,
            'roles' => $roles,
        ]);
    }

    /**
     * Tambah karyawan / operator baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => 'required|string|max:50|unique:users,username',
            'password' => 'required|string|min:6',
            'role' => 'required|in:owner,admin_cabang,kasir,produksi',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'pin' => 'nullable|string|max:6',
        ]);

        User::create([
            'name' => trim($validated['name']),
            'username' => strtolower(trim($validated['username'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'branch_id' => $validated['role'] === 'owner' ? null : ($validated['branch_id'] ?? null),
            'pin' => !empty($validated['pin']) ? trim($validated['pin']) : null,
            'is_active' => true,
        ]);

        return back()->with('success', "Akun '{$validated['name']}' berhasil dibuat.");
    }

    /**
     * Perbarui data profil & peran karyawan.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:6',
            'role' => 'required|in:owner,admin_cabang,kasir,produksi',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'pin' => 'nullable|string|max:6',
            'is_active' => 'boolean',
        ]);

        $user->name = trim($validated['name']);
        $user->username = strtolower(trim($validated['username']));
        $user->role = $validated['role'];
        $user->branch_id = $validated['role'] === 'owner' ? null : ($validated['branch_id'] ?? null);
        $user->pin = !empty($validated['pin']) ? trim($validated['pin']) : null;
        if (isset($validated['is_active'])) $user->is_active = (bool) $validated['is_active'];
        if (!empty($validated['password'])) $user->password = Hash::make($validated['password']);

        $user->save();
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
        $user->is_active = !$user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Akun '{$user->name}' berhasil {$statusText}.");
    }
}