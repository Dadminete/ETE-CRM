<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $cliente_id
 * @property string|null $servicio_id
 * @property int|null $plan_id
 * @property string $numero_contrato
 * @property string $fecha_inicio
 * @property string $estado
 * @property string $precio_mensual
 * @property string|null $fecha_proximo_pago
 */
class Subscription extends Model
{
    use HasUuids;

    protected $table = 'suscripciones';

    protected $fillable = [
        'cliente_id',
        'servicio_id',
        'plan_id',
        'numero_contrato',
        'fecha_inicio',
        'estado',
        'precio_mensual',
        'fecha_proximo_pago',
        'dia_facturacion',
        'notas_servicio',
    ];

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'cliente_id');
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'servicio_id');
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    /** @return HasMany<ClientEquipment, $this> */
    public function equipments(): HasMany
    {
        return $this->hasMany(ClientEquipment::class, 'suscripcion_id');
    }
}
