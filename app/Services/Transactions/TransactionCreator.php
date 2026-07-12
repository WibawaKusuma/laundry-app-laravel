<?php

namespace App\Services\Transactions;

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use App\Models\LaundryPackage;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Services\Promotions\Data\PromotionLineItem;
use App\Services\Promotions\PromotionEvaluator;
use App\Services\Transactions\Data\CreateTransactionData;
use App\Services\Transactions\Data\CreateTransactionItemData;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TransactionCreator
{
    public function __construct(
        private readonly InvoiceNumberGenerator $invoiceNumberGenerator,
        private readonly PromotionEvaluator $promotionEvaluator,
    ) {}

    public function create(CreateTransactionData $data): Transaction
    {
        if ($data->items === []) {
            throw new InvalidArgumentException('Transaction must contain at least one item.');
        }

        return DB::transaction(function () use ($data): Transaction {
            $receivedAt = $data->receivedAt ?? now();
            $packages = $this->packagesFor($data->items);
            $deadlineAt = $this->deadlineFor($receivedAt, $packages);
            $promotionLineItems = $this->promotionLineItemsFor($data->items, $packages);
            $promotionResult = $this->promotionEvaluator->evaluate(
                items: $promotionLineItems,
                options: $data->promotionOptions,
                at: $receivedAt,
            );

            $transaction = Transaction::query()->create([
                'invoice_code' => $this->invoiceNumberGenerator->generate($receivedAt),
                'customer_id' => $data->customerId,
                'user_id' => $data->userId,
                'payment_method_id' => $data->paymentMethodId,
                'status' => TransactionStatus::Baru,
                'payment_status' => PaymentStatus::BelumDibayar,
                'received_at' => $receivedAt,
                'deadline_at' => $deadlineAt,
                'notes' => $data->notes,
            ]);

            foreach ($data->items as $itemData) {
                $package = $packages->get($itemData->laundryPackageId);

                if (! $package instanceof LaundryPackage) {
                    throw new InvalidArgumentException("Package {$itemData->laundryPackageId} was not found.");
                }

                $this->createItemSnapshot($transaction, $package, $itemData);
            }

            $transaction->billingSnapshot()->create($promotionResult->toBillingSnapshotAttributes());

            foreach ($promotionResult->applications as $application) {
                $transaction->appliedPromotions()->create($application->toAppliedPromotionAttributes());
            }

            return $transaction->refresh()->load([
                'items',
                'billingSnapshot',
                'appliedPromotions',
            ]);
        });
    }

    /**
     * @param  array<int, CreateTransactionItemData>  $items
     * @return Collection<int, LaundryPackage>
     */
    private function packagesFor(array $items)
    {
        $packageIds = collect($items)
            ->pluck('laundryPackageId')
            ->unique()
            ->values();

        $packages = LaundryPackage::query()
            ->with(['category', 'serviceType', 'unit'])
            ->whereIn('id', $packageIds)
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($packages->count() !== $packageIds->count()) {
            throw new InvalidArgumentException('One or more selected packages are inactive or not found.');
        }

        return $packages;
    }

    /**
     * @param  Collection<int, LaundryPackage>  $packages
     */
    private function deadlineFor(Carbon $receivedAt, $packages): ?Carbon
    {
        $maxDurationMinutes = (int) $packages->max('duration_minutes');

        if ($maxDurationMinutes <= 0) {
            return null;
        }

        return $receivedAt->copy()->addMinutes($maxDurationMinutes);
    }

    /**
     * @param  array<int, CreateTransactionItemData>  $items
     * @param  Collection<int, LaundryPackage>  $packages
     * @return array<int, PromotionLineItem>
     */
    private function promotionLineItemsFor(array $items, $packages): array
    {
        return array_map(function (CreateTransactionItemData $itemData) use ($packages): PromotionLineItem {
            $qty = $this->normalizeQty($itemData->qty);
            $package = $packages->get($itemData->laundryPackageId);

            if (! $package instanceof LaundryPackage) {
                throw new InvalidArgumentException("Package {$itemData->laundryPackageId} was not found.");
            }

            return PromotionLineItem::fromLaundryPackage($package, $qty);
        }, $items);
    }

    private function createItemSnapshot(
        Transaction $transaction,
        LaundryPackage $package,
        CreateTransactionItemData $itemData,
    ): TransactionItem {
        $qty = $this->normalizeQty($itemData->qty);

        return $transaction->items()->create([
            'laundry_package_id' => $package->id,
            'package_name' => $package->name,
            'service_category_name' => $package->category?->name,
            'service_type_name' => $package->serviceType?->name,
            'unit_name' => $package->unit?->name,
            'unit_code' => $package->unit?->code,
            'qty' => $qty,
            'unit_price' => $package->price,
            'subtotal' => (int) round($package->price * (float) $qty),
            'metadata' => [
                'package_legacy_id' => $package->legacy_id,
                'category_slug' => $package->category?->slug,
                'service_type_slug' => $package->serviceType?->slug,
                'unit_decimal_places' => $package->unit?->decimal_places,
            ],
            'customer_notes' => $itemData->customerNotes,
        ]);
    }

    private function normalizeQty(string|float|int $qty): string
    {
        $normalized = number_format((float) $qty, 3, '.', '');

        if ((float) $normalized <= 0) {
            throw new InvalidArgumentException('Item quantity must be greater than zero.');
        }

        return $normalized;
    }
}
