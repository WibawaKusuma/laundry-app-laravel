<?php

declare(strict_types=1);

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('id') ?? $this->route('staff');

        return [
            'name' => 'required|string|max:100',
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('users', 'username')->ignore($userId),
            ],
            'password' => $userId ? 'nullable|string|min:6' : 'required|string|min:6',
            'role' => 'required|string|max:50',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'pin' => 'nullable|string|max:6',
            'is_active' => 'nullable|boolean',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|exists:modules,code',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan oleh staf lain.',
            'password.required' => 'Password wajib diisi untuk staf baru.',
            'password.min' => 'Password minimal 6 karakter.',
            'role.required' => 'Peran staf wajib dipilih.',
        ];
    }
}
