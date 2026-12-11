<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankInstitution extends Model
{
    use HasUuids;

    protected $table = 'instituciones_bancarias';

    protected $fillable = [
        'nombre',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    /** @return HasMany<FinancialAccount, $this> */
    public function accounts(): HasMany
    {
        return $this->hasMany(FinancialAccount::class, 'institucion_bancaria_id');
    }
}
