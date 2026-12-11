<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $fecha_cierre
 * @property Carbon|null $fecha_pago
 */
class FinancialAccount extends Model
{
    use HasUuids;

    protected $table = 'cuentas_financieras';

    protected $fillable = [
        'nombre',
        'tipo',
        'moneda',
        'banco',
        'institucion_bancaria_id',
        'numero_cuenta',
        'saldo_inicial',
        'limite_credito',
        'fecha_cierre',
        'fecha_pago',
        'cuenta_contable_id',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'saldo_inicial' => 'decimal:2',
            'limite_credito' => 'decimal:2',
            'fecha_cierre' => 'date',
            'fecha_pago' => 'date',
            'activa' => 'boolean',
        ];
    }

    /** @return BelongsTo<AccountingAccount, $this> */
    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'cuenta_contable_id');
    }

    /** @return BelongsTo<BankInstitution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(BankInstitution::class, 'institucion_bancaria_id');
    }

    /** @return HasMany<FinancialTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'cuenta_financiera_id');
    }
}
