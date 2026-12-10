<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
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
 * @property string|null $motivo_estado
 * @property string|null $foto_url
 * @property string|null $foto_path
 * @property string|null $fecha_ingreso
 * @property string|null $created_at
 * @property int $subscriptions_count
 * @property int $active_subscriptions_count
 * @property int $equipments_count
 * @property-read Collection<int, Subscription> $subscriptions
 * @property-read Collection<int, ClientEquipment> $equipments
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
        'telefono_secundario',
        'email',
        'direccion',
        'sector_barrio',
        'ciudad',
        'provincia',
        'codigo_postal',
        'coordenadas_lat',
        'coordenadas_lng',
        'fecha_suscripcion',
        'sexo',
        'foto_url',
        'contacto',
        'contacto_emergencia',
        'telefono_emergencia',
        'referencia_direccion',
        'tipo_cliente',
        'categoria_cliente',
        'estado',
        'motivo_estado',
        'limite_crediticio',
        'credito_disponible',
        'dias_credito',
        'descuento_porcentaje',
        'notas',
        'referido_por',
        'fecha_ingreso',
        'foto_path',
    ];

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'cliente_id');
    }

    /** @return HasMany<ClientEquipment, $this> */
    public function equipments(): HasMany
    {
        return $this->hasMany(ClientEquipment::class, 'cliente_id');
    }
}
