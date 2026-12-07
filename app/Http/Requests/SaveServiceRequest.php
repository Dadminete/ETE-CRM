<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('services.manage') ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:200'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'descripcion_corta' => ['nullable', 'string', 'max:5000'],
            'categoria_id' => ['required', 'uuid', 'exists:categorias,id'],
            'tipo' => ['required', 'string', 'max:50'],
            'es_recurrente' => ['required', 'boolean'],
            'requiere_plan' => ['required', 'boolean'],
            'precio_base' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'moneda' => ['required', 'string', 'size:3'],
            'unidad_tiempo' => ['nullable', 'string', 'max:50'],
            'imagen' => ['nullable', 'string', 'max:2000'],
            'caracteristicas' => ['nullable', 'array', 'max:50'],
            'caracteristicas.*' => ['required', 'string', 'max:255'],
            'activo' => ['required', 'boolean'],
            'destacado' => ['required', 'boolean'],
            'orden' => ['required', 'integer', 'min:0'],
        ];
    }
}
