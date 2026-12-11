<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialAccount extends Model
{
    use HasUuids;

    protected $table = 'cuentas_financieras';

    protected $fillable = [
        'nombre',
        'tipo',
        'moneda',
        'banco',
        'numero_cuenta',
        'saldo_inicial',
        'cuenta_contable_id',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'saldo_inicial' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    /** @return BelongsTo<AccountingAccount, $this> */
    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'cuenta_contable_id');
    }

    /** @return HasMany<FinancialTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'cuenta_financiera_id');
    }
}
