<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->normalizeText($this->input('name')),
            'username' => str($this->input('username'))->lower()->trim()->toString(),
            'email' => $this->blankToNull(str($this->input('email'))->lower()->trim()->toString()),
            'password' => $this->blankToNull($this->input('password')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'max:50', Rule::unique('users', 'username')->ignore($user)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama karyawan',
            'username' => 'username',
            'email' => 'email',
            'role' => 'role',
            'password' => 'password',
            'is_active' => 'status aktif',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function userData(): array
    {
        $data = $this->safe()->only([
            'name',
            'username',
            'email',
            'role',
            'password',
            'is_active',
        ]);

        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        return $data;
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
