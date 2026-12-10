<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('clients.manage') ?? false;
    }

    /** @return array<string, list<string|int|object>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'cedula' => ['nullable', 'string', 'max:20', Rule::unique('clientes', 'cedula')],
            'telefono' => ['nullable', 'string', 'max:20'],
            'telefono_secundario' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'direccion' => ['nullable', 'string', 'max:5000'],
            'sector_barrio' => ['nullable', 'string', 'max:100'],
            'ciudad' => ['nullable', 'string', 'max:50'],
            'provincia' => ['nullable', 'string', 'max:50'],
            'codigo_postal' => ['nullable', 'string', 'max:10'],
            'coordenadas_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'coordenadas_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'fecha_suscripcion' => ['nullable', 'date'],
            'sexo' => ['nullable', 'string', 'max:20'],
            'foto_url' => ['nullable', 'url', 'max:2000'],
            'contacto' => ['nullable', 'string', 'max:100'],
            'contacto_emergencia' => ['nullable', 'string', 'max:100'],
            'telefono_emergencia' => ['nullable', 'string', 'max:20'],
            'referencia_direccion' => ['nullable', 'string', 'max:5000'],
            'tipo_cliente' => ['nullable', 'string', 'max:20'],
            'categoria_cliente' => ['nullable', 'string', 'max:30'],
            'estado' => ['nullable', 'string', 'max:20'],
            'motivo_estado' => [
                Rule::requiredIf(fn (): bool => filled($this->input('estado'))
                    && Str::lower(trim((string) $this->input('estado'))) !== 'activo'),
                'nullable',
                'string',
                'min:10',
                'max:1000',
            ],
            'limite_crediticio' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'credito_disponible' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'dias_credito' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'descuento_porcentaje' => ['nullable', 'numeric', 'between:0,100'],
            'notas' => ['nullable', 'string', 'max:5000'],
            'referido_por' => ['nullable', 'uuid', Rule::exists('clientes', 'id')],
            'fecha_ingreso' => ['nullable', 'date'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'subscriptions' => ['sometimes', 'array', 'max:20'],
            'subscriptions.*.servicio_id' => [
                'nullable',
                'uuid',
                'required_without:subscriptions.*.plan_id',
                Rule::exists('servicios', 'id')->where('activo', true),
            ],
            'subscriptions.*.plan_id' => [
                'nullable',
                'integer',
                'required_without:subscriptions.*.servicio_id',
                Rule::exists('planes', 'id')->where('activo', true),
            ],
            'subscriptions.*.fecha_inicio' => ['required', 'date'],
            'subscriptions.*.fecha_proximo_pago' => ['nullable', 'date'],
            'subscriptions.*.precio_mensual' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'subscriptions.*.dia_facturacion' => ['required', 'integer', 'between:1,31'],
            'subscriptions.*.notas_servicio' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
