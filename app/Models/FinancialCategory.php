<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FinancialCategory extends Model
{
    use HasUuids;

    protected $table = 'categorias_financieras';

    protected $fillable = [
        'nombre',
        'tipo',
        'activa',
        'creada_por',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }
}
