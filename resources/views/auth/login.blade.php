<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1d4ed8">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/pwa-icon.svg" type="image/svg+xml">
    <title>Login - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-950 text-slate-950 antialiased">
    <main class="grid min-h-screen lg:grid-cols-[1.05fr_0.95fr]">
        <section class="hidden bg-[linear-gradient(135deg,#1d4ed8_0%,#0f172a_58%,#111827_100%)] p-10 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-lg bg-white/12 ring-1 ring-white/20">
                    <span class="text-lg font-bold">IS</span>
                </div>
                <div>
                    <p class="text-sm font-semibold">IS Laundry</p>
                    <p class="text-xs text-blue-50/70">Laundry management system</p>
                </div>
            </div>

            <div class="max-w-xl">
                <p class="mb-4 inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-semibold text-blue-50 ring-1 ring-white/15">Dashboard operasional</p>
                <h1 class="text-4xl font-semibold leading-tight tracking-normal xl:text-5xl">Kasir, promo, reward, dan laporan dalam satu sistem yang rapi.</h1>
                <p class="mt-5 max-w-lg text-sm leading-6 text-blue-50/75">Versi Laravel ini disiapkan untuk UI responsif, promo engine yang teruji, audit log, PWA, dan deployment cPanel-friendly.</p>
            </div>

            <div class="grid max-w-2xl grid-cols-3 gap-3">
                <div class="rounded-lg bg-white/10 p-4 ring-1 ring-white/15">
                    <p class="text-2xl font-semibold">PWA</p>
                    <p class="mt-1 text-xs text-blue-50/70">Installable app</p>
                </div>
                <div class="rounded-lg bg-white/10 p-4 ring-1 ring-white/15">
                    <p class="text-2xl font-semibold">Promo</p>
                    <p class="mt-1 text-xs text-blue-50/70">Rule engine</p>
                </div>
                <div class="rounded-lg bg-white/10 p-4 ring-1 ring-white/15">
                    <p class="text-2xl font-semibold">Audit</p>
                    <p class="mt-1 text-xs text-blue-50/70">Traceable</p>
                </div>
            </div>
        </section>

        <section class="flex min-h-screen items-center justify-center bg-slate-100 px-4 py-8 sm:px-6 lg:px-10">
            <div class="w-full max-w-md">
                <div class="mb-8 text-center lg:hidden">
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-lg bg-blue-700 text-white">
                        <span class="font-bold">IS</span>
                    </div>
                    <p class="text-lg font-semibold">IS Laundry</p>
                </div>

                <div class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <div>
                        <h2 class="text-2xl font-semibold">Masuk ke sistem</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan akun admin atau kasir untuk melanjutkan ke dashboard.</p>
                    </div>

                    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                        @csrf

                        <div>
                            <label for="username" class="block text-sm font-medium text-slate-700">Username</label>
                            <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10">
                            @error('username')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                            <input id="password" name="password" type="password" required autocomplete="current-password" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none transition focus:border-blue-600 focus:ring-4 focus:ring-blue-600/10">
                            @error('password')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input name="remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                            <span>Ingat perangkat ini</span>
                        </label>

                        <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-700/20">
                            Login
                        </button>
                    </form>
                </div>

                <p class="mt-5 text-center text-xs text-slate-500">Default lokal: admin/admin12345 atau kasir/kasir12345. Ganti sebelum produksi.</p>
            </div>
        </section>
    </main>
</body>
</html>
