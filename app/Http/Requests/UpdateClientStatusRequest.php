<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('clients.manage') ?? false;
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::in(['activo', 'inactivo'])],
        ];
    }
}
