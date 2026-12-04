<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $nombre
 * @property string $tipo
 * @property string|null $precio_base
 */
class Service extends Model
{
    use HasUuids;

    protected $table = 'servicios';
}
