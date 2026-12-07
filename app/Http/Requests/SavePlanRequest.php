<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('services.manage') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'categoria_id' => ['required', 'uuid', 'exists:categorias,id'],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'moneda' => ['required', 'string', 'size:3'],
            'subida_kbps' => ['required', 'integer', 'min:0'],
            'bajada_mbps' => ['required', 'integer', 'min:0'],
            'detalles' => ['nullable', 'array', 'max:50'],
            'detalles.*' => ['required', 'string', 'max:255'],
            'activo' => ['required', 'boolean'],
            'orden' => ['required', 'integer', 'min:0'],
        ];
    }
}
