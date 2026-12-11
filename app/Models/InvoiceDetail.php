<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class InvoiceDetail extends Model
{
    use HasUuids;

    protected $table = 'detalle_facturas';

    public $timestamps = false;

    protected $fillable = [
        'factura_id',
        'concepto',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'descuento',
        'impuesto',
        'total',
        'servicio_id',
        'producto_id',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
            'precio_unitario' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }
}
