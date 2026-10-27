<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $customerId = $this->route('id') ?? $this->input('id');

        return [
            'name' => [
                'required',
                'string',
                'max:150',
                function ($attribute, $value, $fail) use ($customerId) {
                    $trimmed = strtolower(trim($value));
                    $query = DB::table('customers')
                        ->whereRaw('LOWER(TRIM(name)) = ?', [$trimmed]);

                    if ($customerId) {
                        $query->where('id', '!=', (int)$customerId);
                    }

                    if ($query->exists()) {
                        $fail("Nama pelanggan '{$value}' sudah terdaftar. Mohon berikan nama pembeda (misal: {$value} Darmasaba).");
                    }
                },
            ],
            'phone' => [
                'nullable',
                'string',
                'max:25',
                function ($attribute, $value, $fail) use ($customerId) {
                    if (empty($value)) {
                        return;
                    }

                    $clean = preg_replace('/[^0-9]/', '', $value);
                    if (empty($clean) || in_array($clean, ['0', '00000000000', '000000000', '1111111111', '99999999999'])) {
                        return;
                    }

                    if (strlen($clean) < 8) {
                        $fail("Nomor WhatsApp / HP tidak valid (minimal 8 digit).");
                        return;
                    }

                    $stripped = ltrim($clean, '0');
                    $withZero = '0' . $stripped;
                    $with62 = '62' . $stripped;

                    $query = DB::table('customers')
                        ->where(function ($sub) use ($clean, $stripped, $withZero, $with62) {
                            $sub->where('phone', $clean)
                                ->orWhere('phone', $stripped)
                                ->orWhere('phone', $withZero)
                                ->orWhere('phone', $with62);
                        });

                    if ($customerId) {
                        $query->where('id', '!=', (int)$customerId);
                    }

                    $existing = $query->first();
                    if ($existing) {
                        $fail("Nomor WhatsApp '{$value}' sudah digunakan oleh pelanggan lain ({$existing->name}).");
                    }
                },
            ],
            'address' => 'nullable|string|max:500',
            'customer_type' => 'required|in:umum,mitra',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'customer_type.required' => 'Tipe pelanggan wajib dipilih (Umum atau Mitra).',
            'customer_type.in' => 'Tipe pelanggan hanya boleh Umum atau Mitra.',
        ];
    }
}
