<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => 'required|integer|exists:categories,id',
            'service_type_id' => 'nullable|integer|exists:service_types,id',
            'unit_id' => 'required|integer|exists:units,id',
            'name' => 'required|string|max:150',
            'price' => 'required|numeric|min:0',
            'duration_hours' => 'required|integer|min:1|max:1000',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori layanan wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'unit_id.required' => 'Satuan hitung wajib dipilih.',
            'unit_id.exists' => 'Satuan hitung tidak valid.',
            'name.required' => 'Nama paket layanan wajib diisi.',
            'price.required' => 'Harga layanan wajib diisi.',
            'price.numeric' => 'Harga harus berupa nominal angka.',
            'duration_hours.required' => 'Durasi pengerjaan wajib diisi.',
            'duration_hours.min' => 'Durasi pengerjaan minimal 1 jam.',
        ];
    }
}
