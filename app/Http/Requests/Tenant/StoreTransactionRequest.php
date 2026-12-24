<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => 'nullable|integer|exists:branches,id',
            'customer_id' => 'nullable|integer|exists:customers,id',
            'customer_name' => 'nullable|string|max:150',
            'customer_phone' => 'nullable|string|max:30',
            'items' => 'required|array|min:1',
            'items.*.package_id' => 'required|integer|exists:packages,id',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.piece_count' => 'nullable|integer|min:0',
            'items.*.notes' => 'nullable|string|max:255',
            'use_reward' => 'nullable|boolean',
            'perfume_name' => 'nullable|string|max:50',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'payment_status' => 'required|in:lunas,dp,belum_lunas',
            'amount_paid' => 'nullable|numeric|min:0',
            'expected_total' => 'nullable|numeric|min:0',
            'estimated_days' => 'nullable|integer|min:1|max:30',
            'idempotency_key' => 'nullable|string|max:64',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang pesanan tidak boleh kosong.',
            'items.min' => 'Pilih minimal satu layanan laundry.',
            'items.*.package_id.required' => 'Layanan paket wajib dipilih.',
            'items.*.package_id.exists' => 'Layanan paket yang dipilih tidak valid.',
            'items.*.qty.required' => 'Kuantitas atau berat cucian wajib diisi.',
            'items.*.qty.min' => 'Kuantitas minimal adalah 0.01.',
            'payment_status.required' => 'Status pembayaran wajib dipilih.',
            'payment_status.in' => 'Status pembayaran harus lunas, dp, atau belum lunas.',
            'amount_paid.numeric' => 'Nominal pembayaran harus berupa angka.',
            'estimated_days.min' => 'Estimasi pengerjaan minimal 1 hari.',
        ];
    }
}

