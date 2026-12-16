<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $fecha_gasto
 * @property string $monto
 */
class Expense extends Model
{
    use HasUuids;

    protected $table = 'gastos';

    protected $fillable = [
        'numero_gasto',
        'fecha_gasto',
        'cuenta_financiera_id',
        'cuenta_financiera_secundaria_id',
        'monto_secundario',
        'cuenta_gasto_id',
        'categoria',
        'concepto',
        'monto',
        'proveedor',
        'comprobante',
        'estado',
        'observaciones',
        'asiento_contable_id',
        'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_gasto' => 'date',
            'monto' => 'decimal:2',
            'monto_secundario' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<FinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'cuenta_financiera_id');
    }

    /** @return BelongsTo<FinancialAccount, $this> */
    public function secondaryFinancialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'cuenta_financiera_secundaria_id');
    }

    /** @return BelongsTo<AccountingAccount, $this> */
    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'cuenta_gasto_id');
    }

    /** @return BelongsTo<JournalEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'asiento_contable_id');
    }
}
