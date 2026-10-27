<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\PackageRequest;
use App\Models\Category;
use App\Models\Package;
use App\Models\ServiceType;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    /**
     * Tampilan katalog master paket cucian dan filter kategori.
     */
    public function index(Request $request): Response
    {
        $packages = Package::with(['category', 'serviceType', 'unit'])
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->input('q'));
                $q->where(fn ($sub) => $sub->where('name', 'ilike', "%{$term}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'ilike', "%{$term}%"))
                    ->orWhereHas('serviceType', fn ($s) => $s->where('name', 'ilike', "%{$term}%")));
            })
            ->when($request->filled('category_id') && $request->input('category_id') !== 'all', fn ($q) => $q->where('category_id', $request->input('category_id')))
            ->orderBy('category_id')->orderBy('id')->paginate(20)->withQueryString();

        return Inertia::render('Packages/Index', [
            'packages' => $packages,
            'filters' => $request->only(['q', 'category_id']),
            'summary' => $this->getSummary(),
            'categories' => Category::orderBy('id')->get(),
            'serviceTypes' => ServiceType::orderBy('id')->get(),
            'units' => Unit::orderBy('id')->get(),
        ]);
    }

    /**
     * Ringkasan KPI katalog paket.
     */
    private function getSummary(): array
    {
        $kgUnit = Unit::where('name', 'kg')->first();
        $kgUnitId = $kgUnit ? $kgUnit->id : 1;

        return [
            'total' => Package::count(),
            'kiloan' => Package::where('unit_id', $kgUnitId)->count(),
            'satuan' => Package::where('unit_id', '!=', $kgUnitId)->count(),
            'express' => Package::where('duration_hours', '<=', 4)->count(),
        ];
    }

    /**
     * Tambah paket layanan baru.
     */
    public function store(PackageRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $payload['is_active'] = $payload['is_active'] ?? true;
        Package::create($payload);

        return back()->with('success', 'Paket layanan baru berhasil ditambahkan.');
    }

    /**
     * Perbarui data paket layanan.
     */
    public function update(PackageRequest $request, int $id): RedirectResponse
    {
        $package = Package::findOrFail($id);
        $package->update($request->validated());

        return back()->with('success', "Paket layanan {$package->name} berhasil diperbarui.");
    }

    /**
     * Aktifkan / Nonaktifkan status paket layanan.
     */
    public function toggleActive(int $id): RedirectResponse
    {
        $package = Package::findOrFail($id);
        $package->update(['is_active' => !$package->is_active]);

        $statusText = $package->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Paket {$package->name} berhasil {$statusText}.");
    }
}
