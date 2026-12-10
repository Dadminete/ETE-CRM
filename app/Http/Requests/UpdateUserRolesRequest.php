<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRolesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasPermissionTo('users.manage')
            && $user->hasPermissionTo('roles.manage');
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('roles', 'id')->where('is_active', true),
            ],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ];
    }
}
