<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $cards = DB::table('cuentas_financieras')
                ->where('tipo', 'tarjeta')
                ->get([
                    'id',
                    'saldo_inicial',
                    'limite_credito',
                    'cuenta_contable_id',
                ]);

            foreach ($cards as $card) {
                $initialAvailable = (float) $card->saldo_inicial;
                $initialUsed = max(0, (float) $card->limite_credito - $initialAvailable);
                $entryId = DB::table('asientos_contables')
                    ->where('origen_tipo', 'financial_account')
                    ->where('origen_id', $card->id)
                    ->value('id');

                if ($entryId === null) {
                    continue;
                }

                DB::table('movimientos_contables')
                    ->where('asiento_id', $entryId)
                    ->where('cuenta_id', $card->cuenta_contable_id)
                    ->update([
                        'descripcion' => 'Crédito utilizado inicial',
                        'debe' => 0,
                        'haber' => round($initialUsed, 2),
                        'updated_at' => now(),
                    ]);

                DB::table('movimientos_contables')
                    ->where('asiento_id', $entryId)
                    ->whereIn('cuenta_id', function ($query): void {
                        $query->select('id')
                            ->from('cuentas_contables')
                            ->where('codigo', '3101');
                    })
                    ->update([
                        'descripcion' => 'Crédito disponible inicial',
                        'debe' => round($initialUsed, 2),
                        'haber' => 0,
                        'updated_at' => now(),
                    ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $cards = DB::table('cuentas_financieras')
                ->where('tipo', 'tarjeta')
                ->get([
                    'id',
                    'saldo_inicial',
                    'cuenta_contable_id',
                ]);

            foreach ($cards as $card) {
                $entryId = DB::table('asientos_contables')
                    ->where('origen_tipo', 'financial_account')
                    ->where('origen_id', $card->id)
                    ->value('id');

                if ($entryId === null) {
                    continue;
                }

                DB::table('movimientos_contables')
                    ->where('asiento_id', $entryId)
                    ->where('cuenta_id', $card->cuenta_contable_id)
                    ->update([
                        'descripcion' => 'Saldo utilizado inicial',
                        'debe' => 0,
                        'haber' => round((float) $card->saldo_inicial, 2),
                        'updated_at' => now(),
                    ]);

                DB::table('movimientos_contables')
                    ->where('asiento_id', $entryId)
                    ->whereIn('cuenta_id', function ($query): void {
                        $query->select('id')
                            ->from('cuentas_contables')
                            ->where('codigo', '3101');
                    })
                    ->update([
                        'descripcion' => 'Saldo inicial de tarjeta',
                        'debe' => round((float) $card->saldo_inicial, 2),
                        'haber' => 0,
                        'updated_at' => now(),
                    ]);
            }
        });
    }
};
