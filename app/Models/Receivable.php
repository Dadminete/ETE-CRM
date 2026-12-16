<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $fecha_vencimiento
 * @property string $monto_pendiente
 */
class Receivable extends Model
{
    use HasUuids;

    protected $table = 'cuentas_por_cobrar';

    protected $fillable = [
        'factura_id',
        'cliente_id',
        'numero_documento',
        'fecha_emision',
        'fecha_vencimiento',
        'monto_original',
        'monto_pendiente',
        'moneda',
        'estado',
        'dias_vencido',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'fecha_vencimiento' => 'date',
            'monto_original' => 'decimal:2',
            'monto_pendiente' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'cliente_id');
    }
}
