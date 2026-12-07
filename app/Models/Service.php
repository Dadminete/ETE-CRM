<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $nombre
 * @property string $tipo
 * @property string|null $precio_base
 */
class Service extends Model
{
    use HasUuids;

    protected $table = 'servicios';

    protected $fillable = [
        'nombre',
        'descripcion',
        'descripcion_corta',
        'categoria_id',
        'tipo',
        'es_recurrente',
        'requiere_plan',
        'precio_base',
        'moneda',
        'unidad_tiempo',
        'imagen',
        'caracteristicas',
        'activo',
        'destacado',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'es_recurrente' => 'boolean',
            'requiere_plan' => 'boolean',
            'caracteristicas' => 'array',
            'activo' => 'boolean',
            'destacado' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'categoria_id');
    }
}
