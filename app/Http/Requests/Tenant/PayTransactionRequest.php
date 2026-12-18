<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class PayTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method_id' => 'required|integer|exists:payment_methods,id',
            'amount_paid' => 'required|numeric|min:0',
            'idempotency_key' => 'nullable|string|max:64',
            'complete_order' => 'nullable|boolean',
        ];
    }
}
