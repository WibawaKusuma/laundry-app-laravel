<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\ServiceAttributeRequest;
use App\Models\Category;
use App\Models\ServiceType;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ServiceAttributeController extends Controller
{
    /**
     * Halaman manajemen atribut layanan (Khusus Owner).
     */
    public function index(): Response
    {
        return Inertia::render('Settings/ServiceAttributes', [
            'categories' => Category::withCount('packages')->orderBy('id')->get(),
            'serviceTypes' => ServiceType::withCount('packages')->orderBy('id')->get(),
            'units' => Unit::withCount('packages')->orderBy('id')->get(),
        ]);
    }

    /**
     * Kategori Layanan
     */
    public function storeCategory(ServiceAttributeRequest $request): RedirectResponse
    {
        Category::create($request->validated());
        return back()->with('success', 'Kategori layanan baru berhasil ditambahkan.');
    }

    public function updateCategory(ServiceAttributeRequest $request, int $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $category->update($request->validated());
        return back()->with('success', "Kategori '{$category->name}' berhasil diperbarui.");
    }

    public function destroyCategory(int $id): RedirectResponse
    {
        $category = Category::withCount('packages')->findOrFail($id);
        if ($category->packages_count > 0) {
            return back()->with('error', "Kategori '{$category->name}' tidak dapat dihapus karena masih digunakan oleh {$category->packages_count} paket.");
        }
        $category->delete();
        return back()->with('success', "Kategori '{$category->name}' berhasil dihapus.");
    }

    /**
     * Proses / Jenis Layanan
     */
    public function storeServiceType(ServiceAttributeRequest $request): RedirectResponse
    {
        ServiceType::create($request->validated());
        return back()->with('success', 'Jenis proses layanan baru berhasil ditambahkan.');
    }

    public function updateServiceType(ServiceAttributeRequest $request, int $id): RedirectResponse
    {
        $serviceType = ServiceType::findOrFail($id);
        $serviceType->update($request->validated());
        return back()->with('success', "Jenis proses '{$serviceType->name}' berhasil diperbarui.");
    }

    public function destroyServiceType(int $id): RedirectResponse
    {
        $serviceType = ServiceType::withCount('packages')->findOrFail($id);
        if ($serviceType->packages_count > 0) {
            return back()->with('error', "Jenis proses '{$serviceType->name}' tidak dapat dihapus karena masih digunakan oleh {$serviceType->packages_count} paket.");
        }
        $serviceType->delete();
        return back()->with('success', "Jenis proses '{$serviceType->name}' berhasil dihapus.");
    }

    /**
     * Satuan Hitung
     */
    public function storeUnit(ServiceAttributeRequest $request): RedirectResponse
    {
        Unit::create($request->validated());
        return back()->with('success', 'Satuan hitung baru berhasil ditambahkan.');
    }

    public function updateUnit(ServiceAttributeRequest $request, int $id): RedirectResponse
    {
        $unit = Unit::findOrFail($id);
        $unit->update($request->validated());
        return back()->with('success', "Satuan '{$unit->name}' berhasil diperbarui.");
    }

    public function destroyUnit(int $id): RedirectResponse
    {
        $unit = Unit::withCount('packages')->findOrFail($id);
        if ($unit->packages_count > 0) {
            return back()->with('error', "Satuan '{$unit->name}' tidak dapat dihapus karena masih digunakan oleh {$unit->packages_count} paket.");
        }
        $unit->delete();
        return back()->with('success', "Satuan '{$unit->name}' berhasil dihapus.");
    }
}
