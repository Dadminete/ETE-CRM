<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $cliente_id
 * @property string|null $suscripcion_id
 * @property string $tipo
 * @property string|null $marca
 * @property string|null $modelo
 * @property string|null $numero_serie
 * @property string|null $mac_address
 * @property string|null $fecha_instalacion
 * @property string $estado
 * @property string|null $notas
 * @property string|null $foto_wifi_path
 * @property string|null $foto_cpe_path
 */
class ClientEquipment extends Model
{
    use HasUuids;

    protected $table = 'equipos_clientes';

    protected $fillable = [
        'cliente_id',
        'suscripcion_id',
        'tipo',
        'marca',
        'modelo',
        'numero_serie',
        'mac_address',
        'fecha_instalacion',
        'estado',
        'notas',
        'foto_wifi_path',
        'foto_cpe_path',
    ];

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'cliente_id');
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'suscripcion_id');
    }
}
