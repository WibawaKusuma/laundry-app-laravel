<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\CustomerRequest;
use App\Models\Customer;
use App\Services\BranchContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Tampilan daftar master pelanggan (terkunci per cabang aktif).
     */
    public function index(Request $request): Response
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $query = Customer::with('branch')->forBranch($branchId);

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'ilike', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%");
            });
        }

        if ($request->filled('type') && $request->input('type') !== 'all') {
            $query->where('customer_type', $request->input('type'));
        }

        $customers = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        $summary = [
            'total' => Customer::forBranch($branchId)->count(),
            'umum' => Customer::forBranch($branchId)->where('customer_type', 'umum')->count(),
            'mitra' => Customer::forBranch($branchId)->where('customer_type', 'mitra')->count(),
            'active' => Customer::forBranch($branchId)->where('is_active', true)->count(),
        ];

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => $request->only(['q', 'type']),
            'summary' => $summary,
            'branches' => DB::table('branches')->where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    /**
     * Tambah pelanggan baru (terikat pada cabang aktif).
     */
    public function store(CustomerRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $payload['branch_id'] = BranchContextService::resolveBranchId(
            $request->user(),
            !empty($payload['branch_id']) ? (int) $payload['branch_id'] : null
        );
        $payload['is_active'] = true;
        $payload['phone'] = !empty($payload['phone']) ? trim($payload['phone']) : null;
        $payload['address'] = !empty($payload['address']) ? trim($payload['address']) : null;

        Customer::create($payload);

        return back()->with('success', 'Pelanggan baru berhasil didaftarkan.');
    }

    /**
     * Perbarui data profil pelanggan.
     */
    public function update(CustomerRequest $request, int $id): RedirectResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $customer = Customer::forBranch($branchId)->findOrFail($id);

        $payload = $request->validated();
        unset($payload['branch_id']); // Prevent moving customer across branches silently
        $payload['phone'] = !empty($payload['phone']) ? trim($payload['phone']) : null;
        $payload['address'] = !empty($payload['address']) ? trim($payload['address']) : null;

        $customer->update($payload);

        return back()->with('success', "Data pelanggan {$customer->name} berhasil diperbarui.");
    }

    /**
     * Aktifkan / Nonaktifkan status pelanggan.
     */
    public function toggleActive(Request $request, int $id): RedirectResponse
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $customer = Customer::forBranch($branchId)->findOrFail($id);
        $customer->update(['is_active' => !$customer->is_active]);

        $statusText = $customer->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Pelanggan {$customer->name} berhasil {$statusText}.");
    }

    /**
     * Ambil histori transaksi pelanggan untuk modal detail.
     */
    public function show(Request $request, int $id)
    {
        $branchId = BranchContextService::resolveBranchId($request->user());
        $customer = Customer::with('branch')->forBranch($branchId)->findOrFail($id);

        $transactions = DB::table('transactions')
            ->where('customer_id', $id)
            ->where('branch_id', $branchId)
            ->select('id', 'invoice_code', 'entry_date', 'status', 'payment_status', 'grand_total')
            ->orderBy('id', 'desc')
            ->limit(15)
            ->get();

        return response()->json([
            'customer' => $customer,
            'transactions' => $transactions,
        ]);
    }
}
