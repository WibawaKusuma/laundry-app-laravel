<?php

namespace App\Http\Requests\Customers;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->normalizeName((string) $this->input('name'));
        $phone = $this->normalizePhone($this->input('phone'));

        $this->merge([
            'name' => $name,
            'normalized_name' => mb_strtolower($name),
            'phone' => $this->blankToNull($this->input('phone')),
            'normalized_phone' => $phone,
            'address' => $this->blankToNull($this->input('address')),
            'notes' => $this->blankToNull($this->input('notes')),
            'points_balance' => (int) $this->input('points_balance', 0),
            'is_active' => $this->boolean('is_active', false),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Customer $customer */
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:120'],
            'normalized_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s().]+$/'],
            'normalized_phone' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('customers', 'normalized_phone')
                    ->ignore($customer)
                    ->whereNull('deleted_at'),
            ],
            'address' => ['nullable', 'string', 'max:1000'],
            'points_balance' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama pelanggan',
            'phone' => 'nomor HP',
            'normalized_phone' => 'nomor HP',
            'address' => 'alamat',
            'points_balance' => 'poin member',
            'is_active' => 'status aktif',
            'notes' => 'catatan',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function customerData(): array
    {
        return $this->safe()->only([
            'name',
            'normalized_name',
            'phone',
            'normalized_phone',
            'address',
            'points_balance',
            'is_active',
            'notes',
        ]);
    }

    private function normalizeName(string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', $name) ?? '');
    }

    private function normalizePhone(mixed $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
