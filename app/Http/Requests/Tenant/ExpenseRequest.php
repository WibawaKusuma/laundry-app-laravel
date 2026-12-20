<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'expense_date' => 'required|date',
            'expense_category_id' => ['required_without:category', 'nullable', 'integer', Rule::exists('expense_categories', 'id')->where('is_active', true)],
            'category' => ['required_without:expense_category_id', 'nullable', 'string', 'max:100', Rule::exists('expense_categories', 'name')->where('is_active', true)],
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
            'notes' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'expense_category_id.required_without' => 'Kategori pengeluaran wajib dipilih.',
            'category.required_without' => 'Kategori pengeluaran wajib dipilih.',
            'description.required' => 'Deskripsi keperluan wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 1.',
        ];
    }
}
