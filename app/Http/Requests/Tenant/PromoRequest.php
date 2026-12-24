<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class PromoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'discount_type' => 'required|in:percentage,fixed',
            'discount_value' => 'required|numeric|min:0.01',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'min_order_amount' => 'nullable|numeric|min:0',
            'apply_to_all_branches' => 'boolean',
            'branch_ids' => 'nullable|array|required_if_declined:apply_to_all_branches',
            'branch_ids.*' => 'integer|exists:branches,id',
            'apply_to_all_categories' => 'boolean',
            'category_ids' => 'nullable|array|required_if_declined:apply_to_all_categories',
            'category_ids.*' => 'integer|exists:categories,id',
            'apply_to_all_service_types' => 'boolean',
            'service_type_ids' => 'nullable|array|required_if_declined:apply_to_all_service_types',
            'service_type_ids.*' => 'integer|exists:service_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama promo event wajib diisi.',
            'discount_value.required' => 'Nilai diskon wajib diisi.',
            'branch_ids.required_if_declined' => 'Pilih minimal satu cabang.',
            'category_ids.required_if_declined' => 'Pilih minimal satu kategori layanan.',
            'service_type_ids.required_if_declined' => 'Pilih minimal satu proses layanan.',
            'end_date.after_or_equal' => 'Tanggal berakhir harus sama atau setelah tanggal mulai.',
        ];
    }
}
