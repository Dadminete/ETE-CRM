<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('clients.manage')
            && $this->user()?->hasPermissionTo('services.manage');
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        return [
            'servicio_id' => [
                'nullable',
                'uuid',
                'required_without:plan_id',
                Rule::exists('servicios', 'id')->where('activo', true),
            ],
            'plan_id' => [
                'nullable',
                'integer',
                'required_without:servicio_id',
                Rule::exists('planes', 'id')->where('activo', true),
            ],
            'fecha_inicio' => ['required', 'date'],
            'fecha_proximo_pago' => ['nullable', 'date'],
            'precio_mensual' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'dia_facturacion' => ['required', 'integer', 'between:1,31'],
            'notas_servicio' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
