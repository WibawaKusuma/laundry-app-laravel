<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1d4ed8">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="/icons/favicon.png">
    <title>{{ $title ?? 'Dashboard' }} - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-950 antialiased">
    <div class="min-h-screen lg:grid lg:grid-cols-[17rem_1fr]">
        <aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full border-r border-slate-200 bg-white transition-transform duration-200 lg:static lg:w-auto lg:translate-x-0">
            <div class="flex h-full flex-col">
                <div class="flex h-16 items-center justify-between border-b border-slate-200 px-5">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <span class="app-brand-logo h-11 w-11 shrink-0" aria-hidden="true"></span>
                        <span>
                            <span class="block text-sm font-semibold">IS Laundry</span>
                            <span class="block text-xs text-slate-500">Darmasaba</span>
                        </span>
                    </a>
                    <button type="button" data-sidebar-close class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Tutup menu">X</button>
                </div>

                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                    @php
                        $navItems = [
                            ['label' => 'Dashboard', 'route' => 'dashboard', 'match' => 'dashboard', 'icon' => 'dashboard'],
                            ['label' => 'Pelanggan', 'route' => 'customers.index', 'match' => 'customers.*', 'icon' => 'customers'],
                            ['label' => 'Transaksi', 'route' => 'transactions.index', 'match' => 'transactions.*', 'icon' => 'transactions'],
                            ['label' => 'Paket Laundry', 'route' => 'packages.index', 'match' => 'packages.*', 'icon' => 'packages'],
                            ['label' => 'Promo', 'route' => auth()->user()->isAdmin() ? 'promotions.index' : null, 'match' => 'promotions.*', 'icon' => 'promo'],
                            ['label' => 'Laporan', 'route' => 'reports.index', 'match' => 'reports.*', 'icon' => 'reports'],
                            ['label' => 'Keuangan', 'route' => 'expenses.index', 'match' => 'expenses.*', 'icon' => 'finance'],
                            ['label' => 'Karyawan', 'route' => auth()->user()->isAdmin() ? 'users.index' : null, 'match' => 'users.*', 'icon' => 'users'],
                        ];
                    @endphp

                    @foreach ($navItems as $item)
                        @php
                            $icon = match ($item['icon']) {
                                'dashboard' => '<path d="M3 13h8V3H3v10Zm10 8h8V11h-8v10ZM3 21h8v-6H3v6Zm10-12h8V3h-8v6Z" />',
                                'customers' => '<path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0Zm-11 9a7 7 0 0 1 14 0M20 8v6M23 11h-6" />',
                                'transactions' => '<path d="M7 3h10l3 3v15H7V3Zm10 0v4h4M10 11h8M10 15h8M10 19h5M3 7h2v14h10" />',
                                'packages' => '<path d="m3 8 9-5 9 5-9 5-9-5Zm0 0v8l9 5 9-5V8M12 13v8" />',
                                'promo' => '<path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7M4 8h16v4H4V8Zm8 13V8M12 8H8.5A2.5 2.5 0 1 1 11 5.5V8Zm0 0h3.5A2.5 2.5 0 1 0 13 5.5V8Z" />',
                                'reports' => '<path d="M4 19V5M4 19h16M8 16V9M12 16V5M16 16v-4" />',
                                'finance' => '<path d="M3 6h18v12H3V6Zm3 3h.01M18 15h.01M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z" />',
                                'users' => '<path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0Zm-11 9a7 7 0 0 1 14 0M19 8a3 3 0 0 1 0 6M21 20a5.5 5.5 0 0 0-3-4.9" />',
                                default => '<path d="M12 5v14M5 12h14" />',
                            };
                        @endphp

                        @if ($item['route'])
                            <a href="{{ route($item['route']) }}" class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs($item['match']) ? 'bg-blue-50 text-blue-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-950' }}">
                                <span class="flex min-w-0 items-center gap-3">
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                            </a>
                        @else
                            <div class="flex items-center justify-between rounded-lg px-3 py-2.5 text-sm font-medium text-slate-400">
                                <span class="flex min-w-0 items-center gap-3">
                                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500">soon</span>
                            </div>
                        @endif
                    @endforeach
                </nav>

                <div class="border-t border-slate-200 p-4">
                    <div class="mb-3 rounded-lg bg-slate-50 p-3">
                        <p class="truncate text-sm font-semibold">{{ auth()->user()->name }}</p>
                        <p class="mt-1 text-xs uppercase text-slate-500">{{ auth()->user()->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Logout</button>
                    </form>
                </div>
            </div>
        </aside>

        <div id="sidebar-backdrop" data-sidebar-close class="fixed inset-0 z-30 hidden bg-slate-950/40 lg:hidden"></div>

        <div class="min-w-0">
            <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur">
                <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" data-sidebar-open class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 lg:hidden" aria-label="Buka menu">Menu</button>
                        <div>
                            <h1 class="text-base font-semibold sm:text-lg">{{ $title ?? 'Dashboard' }}</h1>
                            <p class="hidden text-xs text-slate-500 sm:block">{{ $subtitle ?? 'Ringkasan sistem laundry' }}</p>
                        </div>
                    </div>

                    <div></div>
                </div>
            </header>

            <main class="px-4 py-5 sm:px-6 lg:px-8">
                @if (session('status'))
                    <div class="flash-message mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
