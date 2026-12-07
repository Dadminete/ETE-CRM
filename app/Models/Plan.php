<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $nombre
 * @property string $precio
 * @property string $moneda
 * @property int $subida_kbps
 * @property int $bajada_mbps
 */
class Plan extends Model
{
    protected $table = 'planes';

    protected $fillable = [
        'nombre',
        'descripcion',
        'categoria_id',
        'precio',
        'moneda',
        'subida_kbps',
        'bajada_mbps',
        'detalles',
        'activo',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'subida_kbps' => 'integer',
            'bajada_mbps' => 'integer',
            'detalles' => 'array',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'categoria_id');
    }
}
