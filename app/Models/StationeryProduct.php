<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StationeryProduct extends Model
{
    use HasUuids;

    protected $table = 'productos_papeleria';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'costo',
        'precio',
        'itbis_porcentaje',
        'stock',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'costo' => 'decimal:2',
            'precio' => 'decimal:2',
            'itbis_porcentaje' => 'decimal:2',
            'stock' => 'decimal:3',
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<StationerySaleDetail, $this> */
    public function saleDetails(): HasMany
    {
        return $this->hasMany(StationerySaleDetail::class, 'producto_id');
    }
}
