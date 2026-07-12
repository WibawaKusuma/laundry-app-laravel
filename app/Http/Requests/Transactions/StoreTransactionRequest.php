<?php

namespace App\Http\Requests\Transactions;

use App\Models\LaundryPackage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($item): bool => is_array($item))
            ->map(fn (array $item): array => [
                'laundry_package_id' => $item['laundry_package_id'] ?? null,
                'qty' => $item['qty'] ?? null,
                'customer_notes' => $this->blankToNull($item['customer_notes'] ?? null),
            ])
            ->filter(fn (array $item): bool => filled($item['laundry_package_id']) || filled($item['qty']) || filled($item['customer_notes']))
            ->values()
            ->all();

        $this->merge([
            'customer_id' => $this->blankToNull($this->input('customer_id')),
            'payment_method_id' => $this->blankToNull($this->input('payment_method_id')),
            'notes' => $this->blankToNull($this->input('notes')),
            'redeem_member_reward' => $this->boolean('redeem_member_reward'),
            'items' => $items,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'payment_method_id' => ['nullable', 'integer', Rule::exists('payment_methods', 'id')->whereNull('deleted_at')],
            'redeem_member_reward' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.laundry_package_id' => [
                'required',
                'integer',
                Rule::exists('laundry_packages', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:99999'],
            'items.*.customer_notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'pelanggan',
            'payment_method_id' => 'metode bayar',
            'redeem_member_reward' => 'reward member',
            'notes' => 'catatan transaksi',
            'items' => 'item transaksi',
            'items.*.laundry_package_id' => 'paket laundry',
            'items.*.qty' => 'qty',
            'items.*.customer_notes' => 'catatan item',
        ];
    }

    /**
     * @return array<int, array{laundry_package_id: int, qty: string, customer_notes: ?string}>
     */
    public function itemData(): array
    {
        return collect($this->validated('items'))
            ->map(fn (array $item): array => [
                'laundry_package_id' => (int) $item['laundry_package_id'],
                'qty' => number_format((float) $item['qty'], 3, '.', ''),
                'customer_notes' => $item['customer_notes'] ?? null,
            ])
            ->all();
    }

    /**
     * @return array<int, LaundryPackage>
     */
    public function selectedPackages(): array
    {
        $ids = collect($this->itemData())->pluck('laundry_package_id')->unique()->all();

        return LaundryPackage::query()
            ->with(['category', 'serviceType', 'unit'])
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id')
            ->all();
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
