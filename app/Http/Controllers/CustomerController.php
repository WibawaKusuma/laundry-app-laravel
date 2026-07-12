<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customers\StoreCustomerRequest;
use App\Http\Requests\Customers\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'active');

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search): void {
                $normalizedSearch = mb_strtolower($search);
                $normalizedPhone = $this->normalizePhoneSearch($search);

                $query->where(function ($query) use ($search, $normalizedSearch, $normalizedPhone): void {
                    $query
                        ->where('normalized_name', 'like', "%{$normalizedSearch}%")
                        ->orWhere('phone', 'like', "%{$search}%");

                    if ($normalizedPhone !== '') {
                        $query->orWhere('normalized_phone', 'like', "%{$normalizedPhone}%");
                    }
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderByDesc('updated_at')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        return view('customers.create', [
            'customer' => new Customer([
                'is_active' => true,
                'points_balance' => 0,
            ]),
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = Customer::query()->create($request->customerData());

        return redirect()
            ->route('customers.edit', $customer)
            ->with('status', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', [
            'customer' => $customer,
        ]);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->customerData());

        return redirect()
            ->route('customers.edit', $customer)
            ->with('status', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('status', 'Pelanggan berhasil dihapus.');
    }

    private function normalizePhoneSearch(string $search): string
    {
        $digits = preg_replace('/\D+/', '', $search) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
