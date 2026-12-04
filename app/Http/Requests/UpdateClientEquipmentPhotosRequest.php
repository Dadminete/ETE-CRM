<?php

namespace App\Http\Requests;

use App\Models\Client;
use App\Models\ClientEquipment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateClientEquipmentPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        $client = $this->route('client');
        $equipment = $this->route('equipment');

        return $client instanceof Client
            && $equipment instanceof ClientEquipment
            && $equipment->cliente_id === $client->id
            && ($this->user()?->hasPermissionTo('clients.manage') ?? false)
            && ($this->user()?->hasPermissionTo('services.manage') ?? false);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'wifi_photo' => ['nullable', 'required_without:cpe_photo', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'cpe_photo' => ['nullable', 'required_without:wifi_photo', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ];
    }
}
