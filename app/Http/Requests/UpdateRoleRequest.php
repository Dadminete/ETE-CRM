<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('roles.manage') ?? false;
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => $role instanceof Role && $role->is_system
                ? ['required', 'string', 'max:100', Rule::in([$role->name])]
                : ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role)],
            'description' => ['nullable', 'string', 'max:2000'],
            'permission_ids' => ['required', 'array', 'min:1'],
            'permission_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->where('is_active', true),
            ],
        ];
    }
}
