<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\Expense;
use App\Models\FinancialAccount;
use App\Models\FinancialTransaction;
use App\Models\Income;
use App\Models\JournalEntry;
use App\Models\StationerySale;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AccountingService
{
    public function accountByCode(string $code): AccountingAccount
    {
        $account = AccountingAccount::query()
            ->where('codigo', $code)
            ->where('activa', true)
            ->first();

        if (! $account instanceof AccountingAccount) {
            throw new InvalidArgumentException("La cuenta contable {$code} no está configurada.");
        }

        return $account;
    }

    /**
     * @param  array<int, array{cuenta_id: string, descripcion: string, debe?: string|float|int, haber?: string|float|int}>  $lines
     */
    public function postEntry(
        User $user,
        string $date,
        string $concept,
        string $sourceType,
        string $sourceId,
        array $lines,
    ): JournalEntry {
        if (JournalEntry::query()
            ->where('origen_tipo', $sourceType)
            ->where('origen_id', $sourceId)
            ->exists()) {
            throw new InvalidArgumentException('El documento ya tiene un asiento contable.');
        }

        $normalizedLines = [];
        $debit = 0;
        $credit = 0;

        foreach ($lines as $line) {
            $debitAmount = (float) ($line['debe'] ?? 0);
            $creditAmount = (float) ($line['haber'] ?? 0);

            if ($debitAmount < 0 || $creditAmount < 0 || ($debitAmount > 0 && $creditAmount > 0)) {
                throw new InvalidArgumentException('Cada movimiento debe tener débito o crédito, pero no ambos.');
            }

            if ($debitAmount === 0.0 && $creditAmount === 0.0) {
                throw new InvalidArgumentException('Cada movimiento contable debe tener un monto.');
            }

            $account = AccountingAccount::query()
                ->whereKey($line['cuenta_id'])
                ->where('activa', true)
                ->first();

            if (! $account instanceof AccountingAccount) {
                throw new InvalidArgumentException('Una cuenta contable seleccionada no está activa.');
            }

            $debit += $debitAmount;
            $credit += $creditAmount;
            $normalizedLines[] = [
                'cuenta_id' => $account->id,
                'descripcion' => $line['descripcion'],
                'debe' => round($debitAmount, 2),
                'haber' => round($creditAmount, 2),
            ];
        }

        if (abs($debit - $credit) > 0.009) {
            throw new InvalidArgumentException('El asiento no está balanceado.');
        }

        return DB::transaction(function () use ($user, $date, $concept, $sourceType, $sourceId, $normalizedLines): JournalEntry {
            $entry = JournalEntry::query()->create([
                'numero' => $this->nextNumber('AS'),
                'fecha' => $date,
                'concepto' => $concept,
                'origen_tipo' => $sourceType,
                'origen_id' => $sourceId,
                'estado' => 'confirmado',
                'creado_por' => $user->id,
            ]);

            $entry->lines()->createMany($normalizedLines);

            return $entry;
        });
    }

    public function recordInvoice(User $user, ClientInvoice $invoice): JournalEntry
    {
        $entry = $this->postEntry(
            $user,
            $invoice->fecha_factura,
            "Factura {$invoice->numero_factura}",
            'invoice',
            $invoice->id,
            [
                [
                    'cuenta_id' => $this->accountByCode('1301')->id,
                    'descripcion' => 'Cuenta por cobrar',
                    'debe' => $invoice->total,
                ],
                [
                    'cuenta_id' => $this->accountByCode('4101')->id,
                    'descripcion' => 'Ingreso por servicios',
                    'haber' => (float) $invoice->subtotal - (float) $invoice->descuento,
                ],
                [
                    'cuenta_id' => $this->accountByCode('2201')->id,
                    'descripcion' => 'ITBIS por pagar',
                    'haber' => $invoice->itbis,
                ],
            ],
        );

        $invoice->update(['asiento_contable_id' => $entry->id]);

        return $entry;
    }

    public function recordOpeningBalance(User $user, FinancialAccount $financialAccount): ?JournalEntry
    {
        if ($financialAccount->tipo !== 'tarjeta' && (float) $financialAccount->saldo_inicial <= 0) {
            return null;
        }

        $isCreditCard = $financialAccount->tipo === 'tarjeta';
        $initialUsed = $isCreditCard
            ? max(0, (float) $financialAccount->limite_credito - (float) $financialAccount->saldo_inicial)
            : (float) $financialAccount->saldo_inicial;

        return $this->postEntry(
            $user,
            now()->toDateString(),
            "Saldo inicial {$financialAccount->nombre}",
            'financial_account',
            $financialAccount->id,
            [
                [
                    'cuenta_id' => $financialAccount->cuenta_contable_id,
                    'descripcion' => $isCreditCard ? 'Crédito utilizado inicial' : 'Saldo inicial',
                    'debe' => $isCreditCard ? 0 : $initialUsed,
                    'haber' => $isCreditCard ? $initialUsed : 0,
                ],
                [
                    'cuenta_id' => $this->accountByCode('3101')->id,
                    'descripcion' => $isCreditCard ? 'Crédito disponible inicial' : 'Capital inicial',
                    'debe' => $isCreditCard ? $initialUsed : 0,
                    'haber' => $isCreditCard ? 0 : $initialUsed,
                ],
            ],
        );
    }

    public function syncOpeningBalance(User $user, FinancialAccount $financialAccount): ?JournalEntry
    {
        $entry = JournalEntry::query()
            ->where('origen_tipo', 'financial_account')
            ->where('origen_id', $financialAccount->id)
            ->with('lines')
            ->first();

        if ($financialAccount->tipo !== 'tarjeta' && (float) $financialAccount->saldo_inicial <= 0) {
            $entry?->delete();

            return null;
        }

        if (! $entry instanceof JournalEntry) {
            return $this->recordOpeningBalance($user, $financialAccount);
        }

        $isCreditCard = $financialAccount->tipo === 'tarjeta';
        $initialUsed = $isCreditCard
            ? max(0, (float) $financialAccount->limite_credito - (float) $financialAccount->saldo_inicial)
            : (float) $financialAccount->saldo_inicial;
        $capitalAccountId = $this->accountByCode('3101')->id;
        $entry->update([
            'fecha' => now()->toDateString(),
            'concepto' => "Saldo inicial {$financialAccount->nombre}",
        ]);
        $entry->lines()
            ->where('cuenta_id', $financialAccount->cuenta_contable_id)
            ->update([
                'descripcion' => $isCreditCard ? 'Crédito utilizado inicial' : 'Saldo inicial',
                'debe' => $isCreditCard ? 0 : $initialUsed,
                'haber' => $isCreditCard ? $initialUsed : 0,
            ]);
        $entry->lines()
            ->where('cuenta_id', $capitalAccountId)
            ->update([
                'descripcion' => $isCreditCard ? 'Crédito disponible inicial' : 'Capital inicial',
                'debe' => $isCreditCard ? $initialUsed : 0,
                'haber' => $isCreditCard ? 0 : $initialUsed,
            ]);

        return $entry;
    }

    public function recordPayment(User $user, ClientPayment $payment, FinancialAccount $financialAccount): JournalEntry
    {
        $appliedAmount = (float) $payment->monto;
        $discount = (float) $payment->descuento;
        $lines = [
            [
                'cuenta_id' => $financialAccount->cuenta_contable_id,
                'descripcion' => 'Cobro recibido',
                'debe' => $appliedAmount,
            ],
            [
                'cuenta_id' => $this->accountByCode('1301')->id,
                'descripcion' => 'Aplicación a cuenta por cobrar',
                'haber' => $appliedAmount + $discount,
            ],
        ];

        if ($discount > 0) {
            $lines[] = [
                'cuenta_id' => $this->accountByCode('5201')->id,
                'descripcion' => 'Descuento concedido',
                'debe' => $discount,
            ];
        }

        $entry = $this->postEntry(
            $user,
            $payment->fecha_pago,
            "Pago {$payment->numero_pago}",
            'payment',
            $payment->id,
            $lines,
        );

        $payment->update([
            'asiento_contable_id' => $entry->id,
            $financialAccount->tipo === 'caja' ? 'caja_id' : 'cuenta_bancaria_id' => $financialAccount->id,
        ]);

        FinancialTransaction::query()->create([
            'numero' => $this->nextNumber('TF'),
            'tipo' => 'ingreso',
            'fecha' => $payment->fecha_pago,
            'monto' => $appliedAmount,
            'moneda' => $payment->moneda,
            'cuenta_financiera_id' => $financialAccount->id,
            'concepto' => "Cobro {$payment->numero_pago}",
            'origen_tipo' => 'payment',
            'origen_id' => $payment->id,
            'asiento_contable_id' => $entry->id,
            'estado' => 'confirmado',
            'registrado_por' => $user->id,
        ]);

        return $entry;
    }

    public function recordStationerySale(User $user, StationerySale $sale): JournalEntry
    {
        $entry = $this->postEntry(
            $user,
            $sale->fecha_venta,
            "Venta de papelería {$sale->numero_venta}",
            'stationery_sale',
            $sale->id,
            [
                [
                    'cuenta_id' => $sale->financialAccount->cuenta_contable_id,
                    'descripcion' => 'Cobro de venta',
                    'debe' => $sale->total,
                ],
                [
                    'cuenta_id' => $this->accountByCode('4102')->id,
                    'descripcion' => 'Ingreso por papelería',
                    'haber' => (float) $sale->subtotal - (float) $sale->descuento,
                ],
                [
                    'cuenta_id' => $this->accountByCode('2201')->id,
                    'descripcion' => 'ITBIS por pagar',
                    'haber' => $sale->itbis,
                ],
                [
                    'cuenta_id' => $this->accountByCode('5101')->id,
                    'descripcion' => 'Costo de ventas',
                    'debe' => $sale->costo_total,
                ],
                [
                    'cuenta_id' => $this->accountByCode('1103')->id,
                    'descripcion' => 'Salida de inventario',
                    'haber' => $sale->costo_total,
                ],
            ],
        );

        $sale->update(['asiento_contable_id' => $entry->id]);

        FinancialTransaction::query()->create([
            'numero' => $this->nextNumber('TF'),
            'tipo' => 'ingreso',
            'fecha' => $sale->fecha_venta,
            'monto' => $sale->total,
            'moneda' => $sale->financialAccount->moneda,
            'cuenta_financiera_id' => $sale->cuenta_financiera_id,
            'concepto' => "Venta {$sale->numero_venta}",
            'origen_tipo' => 'stationery_sale',
            'origen_id' => $sale->id,
            'asiento_contable_id' => $entry->id,
            'estado' => 'confirmado',
            'registrado_por' => $user->id,
        ]);

        return $entry;
    }

    public function recordExpense(User $user, Expense $expense): JournalEntry
    {
        $total = (float) $expense->monto;
        $secondaryAmount = (float) ($expense->monto_secundario ?? 0);
        $primaryAmount = round($total - $secondaryAmount, 2);
        $lines = [
            [
                'cuenta_id' => $expense->cuenta_gasto_id,
                'descripcion' => $expense->concepto,
                'debe' => $total,
            ],
        ];

        if ($primaryAmount > 0) {
            $lines[] = [
                'cuenta_id' => $expense->financialAccount->cuenta_contable_id,
                'descripcion' => 'Pago del gasto',
                'haber' => $primaryAmount,
            ];
        }

        if ($secondaryAmount > 0) {
            $secondaryAccount = $expense->secondaryFinancialAccount;
            if (! $secondaryAccount instanceof FinancialAccount) {
                throw new InvalidArgumentException('La segunda cuenta financiera del gasto no está disponible.');
            }

            $lines[] = [
                'cuenta_id' => $secondaryAccount->cuenta_contable_id,
                'descripcion' => 'Pago restante del gasto',
                'haber' => $secondaryAmount,
            ];
        }

        $entry = $this->postEntry(
            $user,
            $expense->fecha_gasto,
            "Gasto {$expense->numero_gasto}",
            'expense',
            $expense->id,
            $lines,
        );

        $expense->update(['asiento_contable_id' => $entry->id]);

        $transactions = [
            [
                'account' => $expense->financialAccount,
                'amount' => $primaryAmount,
                'concept' => $secondaryAmount > 0 ? "{$expense->concepto} (parte 1)" : $expense->concepto,
            ],
        ];

        if ($secondaryAmount > 0) {
            $transactions[] = [
                'account' => $expense->secondaryFinancialAccount,
                'amount' => $secondaryAmount,
                'concept' => "{$expense->concepto} (parte 2)",
            ];
        }

        foreach ($transactions as $transaction) {
            if (! $transaction['account'] instanceof FinancialAccount) {
                throw new InvalidArgumentException('Una cuenta financiera del gasto no está disponible.');
            }

            FinancialTransaction::query()->create([
                'numero' => $this->nextNumber('TF'),
                'tipo' => 'gasto',
                'fecha' => $expense->fecha_gasto,
                'monto' => $transaction['amount'],
                'moneda' => $transaction['account']->moneda,
                'cuenta_financiera_id' => $transaction['account']->id,
                'concepto' => $transaction['concept'],
                'origen_tipo' => 'expense',
                'origen_id' => $expense->id,
                'asiento_contable_id' => $entry->id,
                'estado' => 'confirmado',
                'registrado_por' => $user->id,
            ]);
        }

        return $entry;
    }

    public function recordIncome(User $user, Income $income): JournalEntry
    {
        $entry = $this->postEntry(
            $user,
            $income->fecha_ingreso,
            "Ingreso {$income->numero_ingreso}",
            'manual_income',
            $income->id,
            [
                [
                    'cuenta_id' => $income->financialAccount->cuenta_contable_id,
                    'descripcion' => 'Ingreso recibido',
                    'debe' => $income->monto,
                ],
                [
                    'cuenta_id' => $income->cuenta_ingreso_id,
                    'descripcion' => $income->concepto,
                    'haber' => $income->monto,
                ],
            ],
        );

        $income->update(['asiento_contable_id' => $entry->id]);

        FinancialTransaction::query()->create([
            'numero' => $this->nextNumber('TF'),
            'tipo' => 'ingreso',
            'fecha' => $income->fecha_ingreso,
            'monto' => $income->monto,
            'moneda' => $income->financialAccount->moneda,
            'cuenta_financiera_id' => $income->cuenta_financiera_id,
            'concepto' => $income->concepto,
            'origen_tipo' => 'manual_income',
            'origen_id' => $income->id,
            'asiento_contable_id' => $entry->id,
            'estado' => 'confirmado',
            'registrado_por' => $user->id,
        ]);

        return $entry;
    }

    public function reverseEntry(
        User $user,
        JournalEntry $entry,
        string $date,
        string $concept,
    ): JournalEntry {
        $entry->loadMissing('lines');

        return DB::transaction(function () use ($user, $entry, $date, $concept): JournalEntry {
            $reversal = JournalEntry::query()->create([
                'numero' => $this->nextNumber('AS'),
                'fecha' => $date,
                'concepto' => $concept,
                'origen_tipo' => 'reversal',
                'origen_id' => (string) Str::uuid(),
                'estado' => 'confirmado',
                'creado_por' => $user->id,
            ]);

            $reversal->lines()->createMany($entry->lines->map(fn ($line): array => [
                'cuenta_id' => $line->cuenta_id,
                'descripcion' => "Reverso: {$line->descripcion}",
                'debe' => $line->haber,
                'haber' => $line->debe,
            ])->all());

            return $reversal;
        });
    }

    public function recordTransfer(
        User $user,
        string $date,
        string $concept,
        FinancialAccount $source,
        FinancialAccount $destination,
        float $amount,
    ): JournalEntry {
        if ($source->id === $destination->id) {
            throw new InvalidArgumentException('La cuenta de origen y destino deben ser diferentes.');
        }

        if ($source->moneda !== $destination->moneda) {
            throw new InvalidArgumentException('No se pueden traspasar fondos entre monedas diferentes.');
        }

        if ($source->tipo === 'tarjeta' || ($destination->tipo === 'tarjeta' && $source->tipo === 'tarjeta')) {
            throw new InvalidArgumentException('Una tarjeta de crédito solo puede recibir pagos desde una cuenta bancaria.');
        }

        $sourceId = (string) Str::uuid();
        $destinationIsCreditCard = $destination->tipo === 'tarjeta';
        $entry = $this->postEntry(
            $user,
            $date,
            $concept,
            'transfer',
            $sourceId,
            [
                [
                    'cuenta_id' => $destination->cuenta_contable_id,
                    'descripcion' => $destinationIsCreditCard ? 'Pago a tarjeta de crédito' : 'Entrada del traspaso',
                    'debe' => $destinationIsCreditCard ? $amount : $amount,
                    'haber' => $destinationIsCreditCard ? 0 : 0,
                ],
                [
                    'cuenta_id' => $source->cuenta_contable_id,
                    'descripcion' => $destinationIsCreditCard ? 'Pago desde cuenta financiera' : 'Salida del traspaso',
                    'haber' => $amount,
                ],
            ],
        );

        FinancialTransaction::query()->create([
            'numero' => $this->nextNumber('TF'),
            'tipo' => $destinationIsCreditCard ? 'pago_tarjeta' : 'traspaso',
            'fecha' => $date,
            'monto' => $amount,
            'moneda' => $source->moneda,
            'cuenta_financiera_id' => $source->id,
            'cuenta_contraparte_id' => $destination->id,
            'concepto' => $concept,
            'origen_tipo' => 'transfer',
            'origen_id' => $sourceId,
            'asiento_contable_id' => $entry->id,
            'estado' => 'confirmado',
            'registrado_por' => $user->id,
        ]);

        return $entry;
    }

    private function nextNumber(string $prefix): string
    {
        return sprintf(
            '%s-%s-%s',
            $prefix,
            now()->format('Ymd'),
            Str::upper(Str::random(8)),
        );
    }
}
