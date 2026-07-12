<?php

namespace App\Http\Requests\PromotionRules;

use App\Enums\PromotionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePromotionRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $conditions = $this->input('conditions');

        $this->merge([
            'name' => $this->normalizeText($this->input('name')),
            'label' => $this->normalizeText($this->input('label')),
            'is_active' => $this->boolean('is_active'),
            'min_qty' => number_format((float) $this->input('min_qty', 0), 3, '.', ''),
            'free_qty' => number_format((float) $this->input('free_qty', 0), 3, '.', ''),
            'unit_code' => $this->blankToNull($this->input('unit_code')),
            'conditions' => is_string($conditions) ? trim($conditions) : $conditions,
            'starts_at' => $this->blankToNull($this->input('starts_at')),
            'ends_at' => $this->blankToNull($this->input('ends_at')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PromotionType::class)],
            'name' => ['required', 'string', 'max:150'],
            'label' => ['required', 'string', 'max:180'],
            'is_active' => ['required', 'boolean'],
            'priority' => ['required', 'integer', 'min:0', 'max:1000'],
            'min_qty' => ['required', 'numeric', 'min:0', 'max:99999'],
            'free_qty' => ['required', 'numeric', 'min:0', 'max:99999'],
            'unit_code' => ['nullable', 'string', 'max:30'],
            'conditions' => ['nullable', 'json'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'tipe promo',
            'name' => 'nama promo',
            'label' => 'label nota',
            'priority' => 'prioritas',
            'min_qty' => 'minimal qty',
            'free_qty' => 'qty gratis',
            'unit_code' => 'kode satuan',
            'conditions' => 'kondisi JSON',
            'starts_at' => 'mulai',
            'ends_at' => 'berakhir',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function ruleData(): array
    {
        $data = $this->safe()->only([
            'type',
            'name',
            'label',
            'is_active',
            'priority',
            'min_qty',
            'free_qty',
            'unit_code',
            'starts_at',
            'ends_at',
        ]);

        $conditions = $this->validated('conditions');
        $data['conditions'] = $conditions ? json_decode($conditions, true) : null;

        return $data;
    }

    private function normalizeText(mixed $value): string
    {
        return trim(preg_replace('/\s+/', ' ', (string) $value) ?? '');
    }

    private function blankToNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
