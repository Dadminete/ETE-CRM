<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $fecha_ingreso
 * @property string $monto
 */
class Income extends Model
{
    use HasUuids;

    protected $table = 'ingresos';

    protected $fillable = [
        'numero_ingreso',
        'fecha_ingreso',
        'cuenta_financiera_id',
        'cuenta_ingreso_id',
        'categoria_id',
        'concepto',
        'monto',
        'cliente',
        'comprobante',
        'estado',
        'observaciones',
        'asiento_contable_id',
        'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'date',
            'monto' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<FinancialAccount, $this> */
    public function financialAccount(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'cuenta_financiera_id');
    }

    /** @return BelongsTo<AccountingAccount, $this> */
    public function incomeAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'cuenta_ingreso_id');
    }

    /** @return BelongsTo<FinancialCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'categoria_id');
    }

    /** @return BelongsTo<JournalEntry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class, 'asiento_contable_id');
    }
}
