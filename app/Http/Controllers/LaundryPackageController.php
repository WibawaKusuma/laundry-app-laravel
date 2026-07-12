<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaundryPackages\StoreLaundryPackageRequest;
use App\Http\Requests\LaundryPackages\UpdateLaundryPackageRequest;
use App\Models\LaundryPackage;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaundryPackageController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'active');
        $categoryId = $request->integer('category_id') ?: null;

        $packages = LaundryPackage::query()
            ->with(['category', 'serviceType', 'unit'])
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($categoryId !== null, fn ($query) => $query->where('service_category_id', $categoryId))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('packages.index', [
            'packages' => $packages,
            'categories' => $this->categories(),
            'search' => $search,
            'status' => $status,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('packages.create', [
            'package' => new LaundryPackage([
                'duration_minutes' => 0,
                'is_active' => true,
            ]),
            ...$this->formOptions(),
        ]);
    }

    public function store(StoreLaundryPackageRequest $request): RedirectResponse
    {
        $package = LaundryPackage::query()->create($request->packageData());

        return redirect()
            ->route('packages.edit', $package)
            ->with('status', 'Paket laundry berhasil ditambahkan.');
    }

    public function edit(LaundryPackage $package): View
    {
        $package->load(['category', 'serviceType', 'unit']);

        return view('packages.edit', [
            'package' => $package,
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateLaundryPackageRequest $request, LaundryPackage $package): RedirectResponse
    {
        $package->update($request->packageData());

        return redirect()
            ->route('packages.edit', $package)
            ->with('status', 'Paket laundry berhasil diperbarui.');
    }

    public function destroy(LaundryPackage $package): RedirectResponse
    {
        $package->delete();

        return redirect()
            ->route('packages.index')
            ->with('status', 'Paket laundry berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'categories' => $this->categories(),
            'serviceTypes' => ServiceType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'units' => Unit::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
        ];
    }

    private function categories()
    {
        return ServiceCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
