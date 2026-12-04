<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $codigo_cliente
 * @property string $nombre
 * @property string $apellidos
 * @property string|null $cedula
 * @property string|null $telefono
 * @property string|null $email
 * @property string $estado
 * @property string|null $foto_url
 * @property string|null $foto_path
 * @property string|null $fecha_ingreso
 * @property string|null $created_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Subscription> $subscriptions
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ClientEquipment> $equipments
 */
class Client extends Model
{
    use HasUuids;

    protected $table = 'clientes';

    protected $fillable = [
        'codigo_cliente',
        'cedula',
        'nombre',
        'apellidos',
        'telefono',
        'email',
        'estado',
        'foto_path',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'cliente_id');
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(ClientEquipment::class, 'cliente_id');
    }
}
