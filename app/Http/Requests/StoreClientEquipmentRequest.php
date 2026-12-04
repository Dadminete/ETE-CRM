<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientEquipmentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('mac_address'))) {
            $this->merge(['mac_address' => strtoupper(trim($this->input('mac_address')))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('clients.manage')
            && $this->user()?->hasPermissionTo('services.manage');
    }

    /** @return array<string, list<string|object>> */
    public function rules(): array
    {
        $client = $this->route('client');
        abort_unless($client instanceof Client, 404);

        return [
            'suscripcion_id' => [
                'nullable',
                'uuid',
                Rule::exists('suscripciones', 'id')->where('cliente_id', $client->getKey()),
            ],
            'tipo' => ['required', 'string', 'max:50'],
            'marca' => ['nullable', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:100'],
            'numero_serie' => ['nullable', 'string', 'max:100'],
            'mac_address' => [
                'nullable',
                'string',
                'max:17',
                'regex:/\A(?:[0-9A-F]{2}[:-]){5}[0-9A-F]{2}\z/',
            ],
            'fecha_instalacion' => ['nullable', 'date'],
            'notas' => ['nullable', 'string', 'max:5000'],
            'wifi_photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'cpe_photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ];
    }
}
