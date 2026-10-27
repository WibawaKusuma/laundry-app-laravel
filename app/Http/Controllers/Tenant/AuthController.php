<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    /**
     * Tampilan form Login (Password & Quick Cashier PIN).
     */
    public function loginPage(Request $request): Response|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            return redirect($user->isProduksi() ? '/orders' : '/pos');
        }

        $cashiers = User::where('is_active', true)
            ->whereNotNull('pin')
            ->select('id', 'name', 'username', 'role')
            ->get();

        return Inertia::render('Auth/Login', [
            'cashiers' => $cashiers,
        ]);
    }

    /**
     * Proses autentikasi standar (Username & Password).
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $remember = (bool) $request->input('remember', false);

        if (Auth::attempt(['username' => strtolower(trim($credentials['username'])), 'password' => $credentials['password'], 'is_active' => true], $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            $branchId = $user->branch_id ?? DB::table('branches')->where('is_active', true)->first()?->id;
            session(['active_branch_id' => $branchId]);

            return redirect()->intended($user->isProduksi() ? '/orders' : '/pos');
        }

        return back()->with('error', 'Username atau password salah, atau akun telah dinonaktifkan.');
    }

    /**
     * Proses autentikasi cepat kasir via PIN tablet.
     */
    public function loginPin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'pin' => 'required|string|max:6',
        ]);

        $user = User::where('username', strtolower(trim($validated['username'])))
            ->where('pin', trim($validated['pin']))
            ->where('is_active', true)
            ->first();

        if (!$user) {
            return back()->with('error', 'PIN tidak sesuai atau akun kasir tidak aktif!');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $branchId = $user->branch_id ?? DB::table('branches')->where('is_active', true)->first()?->id;
        session(['active_branch_id' => $branchId]);

        return redirect()->intended($user->isProduksi() ? '/orders' : '/pos');
    }

    /**
     * Keluar dari sesi aplikasi.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /**
     * Ubah password pengguna yang sedang login.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai!',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok!',
            'password.min' => 'Password baru minimal 6 karakter!',
        ]);

        $request->user()->update([
            'password' => bcrypt($validated['password']),
        ]);

        return back()->with('success', 'Password akun Anda berhasil diperbarui!');
    }
}