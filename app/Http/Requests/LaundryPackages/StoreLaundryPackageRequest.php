<?php

namespace App\Http\Requests\LaundryPackages;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLaundryPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $durationHours = (float) $this->input('duration_hours', 0);

        $this->merge([
            'name' => $this->normalizeName((string) $this->input('name')),
            'price' => (int) $this->input('price', 0),
            'duration_hours' => $durationHours,
            'duration_minutes' => (int) round($durationHours * 60),
            'is_reward_eligible' => $this->boolean('is_reward_eligible'),
            'is_daily_promo_eligible' => $this->boolean('is_daily_promo_eligible'),
            'is_shoes_promo_eligible' => $this->boolean('is_shoes_promo_eligible'),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'service_category_id' => ['required', 'integer', Rule::exists('service_categories', 'id')->whereNull('deleted_at')],
            'service_type_id' => ['required', 'integer', Rule::exists('service_types', 'id')->whereNull('deleted_at')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'duration_hours' => ['required', 'numeric', 'min:0', 'max:8760'],
            'duration_minutes' => ['required', 'integer', 'min:0', 'max:525600'],
            'is_reward_eligible' => ['required', 'boolean'],
            'is_daily_promo_eligible' => ['required', 'boolean'],
            'is_shoes_promo_eligible' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'service_category_id' => 'kategori layanan',
            'service_type_id' => 'tipe layanan',
            'unit_id' => 'satuan',
            'name' => 'nama paket',
            'price' => 'harga',
            'duration_hours' => 'durasi',
            'is_reward_eligible' => 'reward member',
            'is_daily_promo_eligible' => 'promo daily',
            'is_shoes_promo_eligible' => 'promo sepatu',
            'is_active' => 'status aktif',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function packageData(): array
    {
        return $this->safe()->only([
            'service_category_id',
            'service_type_id',
            'unit_id',
            'name',
            'price',
            'duration_minutes',
            'is_reward_eligible',
            'is_daily_promo_eligible',
            'is_shoes_promo_eligible',
            'is_active',
        ]);
    }

    private function normalizeName(string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', $name) ?? '');
    }
}
