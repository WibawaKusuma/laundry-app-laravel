<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Models\Customer;
use App\Models\LaundryPackage;
use App\Models\PaymentMethod;
use App\Models\ServiceCategory;
use App\Models\ServiceType;
use App\Models\Transaction;
use App\Services\Messaging\TransactionWhatsappMessage;
use App\Services\Promotions\Data\PromotionEvaluationOptions;
use App\Services\Transactions\Data\CreateTransactionData;
use App\Services\Transactions\Data\CreateTransactionItemData;
use App\Services\Transactions\TransactionCreator;
use App\Services\Transactions\TransactionStatusWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status', 'active');
        $paymentStatus = $request->query('payment_status', 'all');
        $activeStatuses = [
            TransactionStatus::Baru->value,
            TransactionStatus::Proses->value,
            TransactionStatus::Selesai->value,
        ];

        $transactions = Transaction::query()
            ->with(['customer', 'billingSnapshot'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search): void {
                $normalizedSearch = mb_strtolower($search);

                $query->where(function ($query) use ($search, $normalizedSearch): void {
                    $query
                        ->where('invoice_code', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($query) => $query->where('normalized_name', 'like', "%{$normalizedSearch}%"));
                });
            })
            ->when($status !== 'all' && $status !== 'active', fn ($query) => $query->where('status', $status))
            ->when($status === 'active', fn ($query) => $query->whereIn('status', $activeStatuses))
            ->when($paymentStatus !== 'all', fn ($query) => $query->where('payment_status', $paymentStatus))
            ->latest('received_at')
            ->paginate(12)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'search' => $search,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'transactionStatuses' => TransactionStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('transactions.create', [
            ...$this->formOptions(),
        ]);
    }

    public function store(StoreTransactionRequest $request, TransactionCreator $transactionCreator): RedirectResponse
    {
        $items = collect($request->itemData())
            ->map(fn (array $item): CreateTransactionItemData => new CreateTransactionItemData(
                laundryPackageId: $item['laundry_package_id'],
                qty: $item['qty'],
                customerNotes: $item['customer_notes'],
            ))
            ->all();

        $transaction = $transactionCreator->create(new CreateTransactionData(
            customerId: $request->validated('customer_id'),
            userId: $request->user()?->id,
            items: $items,
            paymentMethodId: $request->validated('payment_method_id'),
            notes: $request->validated('notes'),
            promotionOptions: new PromotionEvaluationOptions(
                redeemMemberReward: (bool) $request->validated('redeem_member_reward'),
            ),
        ));

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('status', 'Transaksi berhasil dibuat.');
    }

    public function show(
        Transaction $transaction,
        TransactionStatusWorkflow $statusWorkflow,
        TransactionWhatsappMessage $whatsappMessage,
    ): View {
        $transaction->load([
            'customer',
            'user',
            'paymentMethod',
            'items',
            'billingSnapshot',
            'appliedPromotions',
        ]);

        return view('transactions.show', [
            'transaction' => $transaction,
            'nextStatuses' => $statusWorkflow->nextStatuses($transaction),
            'whatsappUrl' => $whatsappMessage->urlFor($transaction),
            'paymentMethods' => PaymentMethod::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'customers' => Customer::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(500)
                ->get(),
            'categories' => ServiceCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'serviceTypes' => ServiceType::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'packages' => LaundryPackage::query()
                ->with(['category', 'serviceType', 'unit'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'paymentMethods' => PaymentMethod::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ];
    }
}
