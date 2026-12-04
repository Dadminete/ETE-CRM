<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
