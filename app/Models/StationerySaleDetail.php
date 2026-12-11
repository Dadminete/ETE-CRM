<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StationerySaleDetail extends Model
{
    use HasUuids;

    protected $table = 'detalle_ventas_papeleria';

    protected $fillable = [
        'venta_id',
        'producto_id',
        'cantidad',
        'precio_unitario',
        'costo_unitario',
        'subtotal',
        'itbis',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
            'precio_unitario' => 'decimal:2',
            'costo_unitario' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'itbis' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<StationeryProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(StationeryProduct::class, 'producto_id');
    }
}
