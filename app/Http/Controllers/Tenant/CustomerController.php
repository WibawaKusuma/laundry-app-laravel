<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\CustomerRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    /**
     * Tampilan daftar master pelanggan dan statistik loyalty.
     */
    public function index(Request $request): Response
    {
        $query = Customer::query()->with('branch');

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
            'total' => Customer::count(),
            'umum' => Customer::where('customer_type', 'umum')->count(),
            'mitra' => Customer::where('customer_type', 'mitra')->count(),
            'total_points' => (int) Customer::sum('member_points'),
        ];

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => $request->only(['q', 'type']),
            'summary' => $summary,
            'branches' => DB::table('branches')->where('is_active', true)->select('id', 'name')->get(),
        ]);
    }

    /**
     * Tambah pelanggan baru.
     */
    public function store(CustomerRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $payload['branch_id'] = $payload['branch_id'] ?? session('active_branch_id', 1);
        $payload['member_points'] = 0;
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
        $payload = $request->validated();
        $payload['phone'] = !empty($payload['phone']) ? trim($payload['phone']) : null;
        $payload['address'] = !empty($payload['address']) ? trim($payload['address']) : null;

        $customer = Customer::findOrFail($id);
        $customer->update($payload);

        return back()->with('success', "Data pelanggan {$customer->name} berhasil diperbarui.");
    }

    /**
     * Aktifkan / Nonaktifkan status pelanggan.
     */
    public function toggleActive(int $id): RedirectResponse
    {
        $customer = Customer::findOrFail($id);
        $customer->update(['is_active' => !$customer->is_active]);

        $statusText = $customer->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Pelanggan {$customer->name} berhasil {$statusText}.");
    }

    /**
     * Ambil histori transaksi dan ledger poin pelanggan untuk modal detail.
     */
    public function show(int $id)
    {
        $customer = Customer::with('branch')->findOrFail($id);
        
        $transactions = DB::table('transactions')
            ->where('customer_id', $id)
            ->select('id', 'invoice_code', 'entry_date', 'status', 'payment_status', 'grand_total')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        $pointLogs = DB::table('point_ledger')
            ->where('customer_id', $id)
            ->select('id', 'type', 'delta', 'balance_after', 'description', 'created_at')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'customer' => $customer,
            'transactions' => $transactions,
            'point_logs' => $pointLogs,
        ]);
    }
}
