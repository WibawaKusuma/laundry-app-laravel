<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class BrandSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'company_name' => 'required|string|max:100',
            'receipt_footer' => 'nullable|string|max:255',
            'enable_expenses' => 'boolean',
            'enable_point_system' => 'boolean',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ];
    }
}
