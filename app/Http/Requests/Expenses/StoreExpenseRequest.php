<?php

namespace App\Http\Requests\Expenses;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'description' => $this->normalizeText($this->input('description')),
            'amount' => (int) preg_replace('/\D+/', '', (string) $this->input('amount', 0)),
            'notes' => $this->blankToNull($this->input('notes')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expense_category_id' => ['nullable', 'integer', Rule::exists('expense_categories', 'id')->whereNull('deleted_at')],
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'expense_category_id' => 'kategori pengeluaran',
            'expense_date' => 'tanggal',
            'description' => 'deskripsi',
            'amount' => 'nominal',
            'notes' => 'catatan',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function expenseData(): array
    {
        return $this->safe()->only([
            'expense_category_id',
            'expense_date',
            'description',
            'amount',
            'notes',
        ]);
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
