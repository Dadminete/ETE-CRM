<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateClientStatusRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('motivo'))) {
            $this->merge(['motivo' => Str::of($this->input('motivo'))->squish()->toString()]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('clients.manage') ?? false;
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        return [
            'estado' => ['required', 'string', Rule::in(['activo', 'inactivo'])],
            'motivo' => [
                Rule::requiredIf(fn (): bool => $this->input('estado') === 'inactivo'),
                'nullable',
                'string',
                'min:10',
                'max:1000',
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'motivo.required' => 'Escribe el motivo para inhabilitar al cliente.',
            'motivo.min' => 'El motivo debe tener al menos 10 caracteres.',
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.',
        ];
    }
}
