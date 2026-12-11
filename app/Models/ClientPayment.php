<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientPayment extends Model
{
    use HasUuids;

    protected $table = 'pagos_clientes';

    protected $fillable = [
        'factura_id',
        'cliente_id',
        'numero_pago',
        'fecha_pago',
        'monto',
        'descuento',
        'moneda',
        'metodo_pago',
        'numero_referencia',
        'estado',
        'observaciones',
        'cuenta_bancaria_id',
        'caja_id',
        'recibido_por',
        'asiento_contable_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_pago' => 'date',
            'monto' => 'decimal:2',
            'descuento' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<ClientInvoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(ClientInvoice::class, 'factura_id');
    }

    /** @return BelongsTo<FinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'cuenta_bancaria_id');
    }

    /** @return BelongsTo<JournalEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'asiento_contable_id');
    }
}
