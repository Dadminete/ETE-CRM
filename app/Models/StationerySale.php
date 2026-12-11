<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $fecha_venta
 * @property string $subtotal
 * @property string $descuento
 * @property string $itbis
 * @property string $total
 * @property string $costo_total
 */
class StationerySale extends Model
{
    use HasUuids;

    protected $table = 'ventas_papeleria';

    protected $fillable = [
        'numero_venta',
        'fecha_venta',
        'cliente_id',
        'cuenta_financiera_id',
        'subtotal',
        'descuento',
        'itbis',
        'total',
        'costo_total',
        'estado',
        'observaciones',
        'asiento_contable_id',
        'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_venta' => 'date',
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'itbis' => 'decimal:2',
            'total' => 'decimal:2',
            'costo_total' => 'decimal:2',
        ];
    }

    /** @return HasMany<StationerySaleDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(StationerySaleDetail::class, 'venta_id');
    }

    /** @return BelongsTo<FinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'cuenta_financiera_id');
    }

    /** @return BelongsTo<JournalEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'asiento_contable_id');
    }
}
