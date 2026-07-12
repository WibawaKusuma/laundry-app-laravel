<?php

namespace App\Http\Requests\TransactionStatuses;

use App\Enums\TransactionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdvanceTransactionStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(TransactionStatus::class)],
        ];
    }

    public function targetStatus(): TransactionStatus
    {
        return TransactionStatus::from((string) $this->validated('status'));
    }
}
