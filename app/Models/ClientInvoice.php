<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $fecha_factura
 * @property Carbon|null $fecha_vencimiento
 * @property string $subtotal
 * @property string $descuento
 * @property string $itbis
 * @property string $total
 */
class ClientInvoice extends Model
{
    use HasUuids;

    protected $table = 'facturas_clientes';

    protected $fillable = [
        'numero_factura',
        'cliente_id',
        'tipo_factura',
        'fecha_factura',
        'fecha_vencimiento',
        'periodo_facturado_inicio',
        'periodo_facturado_fin',
        'subtotal',
        'descuento',
        'itbis',
        'total',
        'estado',
        'forma_pago',
        'observaciones',
        'contrato_id',
        'facturada_por',
        'asiento_contable_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_factura' => 'date',
            'fecha_vencimiento' => 'date',
            'periodo_facturado_inicio' => 'date',
            'periodo_facturado_fin' => 'date',
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'itbis' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Client, $this> */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'cliente_id');
    }

    /** @return HasMany<InvoiceDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(InvoiceDetail::class, 'factura_id');
    }

    /** @return HasMany<ClientPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(ClientPayment::class, 'factura_id');
    }

    /** @return HasMany<Receivable, $this> */
    public function receivables(): HasMany
    {
        return $this->hasMany(Receivable::class, 'factura_id');
    }

    /** @return BelongsTo<JournalEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'asiento_contable_id');
    }
}
