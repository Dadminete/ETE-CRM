<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['username', 'email'] as $field) {
            if (is_string($this->input($field))) {
                $normalized[$field] = Str::lower(trim($this->input($field)));
            }
        }

        $this->merge($normalized);
    }

    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasPermissionTo('users.manage')
            && $user->hasPermissionTo('roles.manage');
    }

    /** @return array<string, list<string|int|object>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username'),
            ],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::min(12)],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where('is_active', true),
            ],
            'confirm_email_ownership' => ['accepted'],
        ];
    }
}
