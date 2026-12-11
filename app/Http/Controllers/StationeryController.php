<?php

namespace App\Http\Controllers;

use App\Models\FinancialAccount;
use App\Models\StationeryProduct;
use App\Models\StationerySale;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StationeryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('stationery.view'), 403);

        return Inertia::render('stationery/index', [
            'products' => StationeryProduct::query()->orderBy('nombre')->get(),
            'financialAccounts' => FinancialAccount::query()
                ->where('activa', true)
                ->whereIn('tipo', ['caja', 'ahorro', 'digital'])
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tipo', 'moneda']),
            'sales' => StationerySale::query()
                ->with('financialAccount:id,nombre')
                ->orderByDesc('fecha_venta')
                ->limit(50)
                ->get()
                ->map(fn (StationerySale $sale): array => [
                    'id' => $sale->id,
                    'numero_venta' => $sale->numero_venta,
                    'fecha_venta' => $sale->fecha_venta->toDateString(),
                    'cuenta_financiera' => $sale->financialAccount?->nombre,
                    'subtotal' => $sale->subtotal,
                    'itbis' => $sale->itbis,
                    'total' => $sale->total,
                    'costo_total' => $sale->costo_total,
                    'estado' => $sale->estado,
                ]),
            'canManage' => $user->hasPermissionTo('stationery.manage'),
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('stationery.manage'), 403);

        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:30', 'unique:productos_papeleria,codigo'],
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'costo' => ['required', 'numeric', 'gte:0'],
            'precio' => ['required', 'numeric', 'gt:0'],
            'itbis_porcentaje' => ['required', 'numeric', 'between:0,100'],
            'stock' => ['required', 'numeric', 'gte:0'],
        ]);

        StationeryProduct::query()->create($validated);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'El producto fue creado.',
        ]);

        return to_route('stationery.index');
    }

    public function storeSale(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('stationery.manage'), 403);

        $validated = $request->validate([
            'fecha_venta' => ['required', 'date'],
            'cuenta_financiera_id' => ['required', 'uuid', 'exists:cuentas_financieras,id'],
            'cliente_id' => ['nullable', 'uuid', 'exists:clientes,id'],
            'descuento' => ['nullable', 'numeric', 'gte:0'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.producto_id' => ['required', 'uuid', 'exists:productos_papeleria,id'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        $financialAccount = FinancialAccount::query()
            ->whereKey($validated['cuenta_financiera_id'])
            ->where('activa', true)
            ->whereIn('tipo', ['caja', 'ahorro', 'digital'])
            ->first();

        if (! $financialAccount instanceof FinancialAccount) {
            throw ValidationException::withMessages(['cuenta_financiera_id' => 'La cuenta financiera no está activa.']);
        }

        DB::transaction(function () use ($user, $validated, $financialAccount, $accounting): void {
            $subtotal = 0;
            $cost = 0;
            $details = [];

            foreach ($validated['items'] as $item) {
                $product = StationeryProduct::query()
                    ->whereKey($item['producto_id'])
                    ->where('activo', true)
                    ->lockForUpdate()
                    ->first();

                if (! $product instanceof StationeryProduct) {
                    throw ValidationException::withMessages(['items' => 'Hay un producto inactivo.']);
                }

                $quantity = (float) $item['cantidad'];
                if ($quantity > (float) $product->stock) {
                    throw ValidationException::withMessages(['items' => "No hay inventario suficiente para {$product->nombre}."]);
                }

                $lineSubtotal = round($quantity * (float) $product->precio, 2);
                $lineCost = round($quantity * (float) $product->costo, 2);
                $subtotal += $lineSubtotal;
                $cost += $lineCost;
                $details[] = [
                    'producto_id' => $product->id,
                    'cantidad' => $quantity,
                    'precio_unitario' => $product->precio,
                    'costo_unitario' => $product->costo,
                    'subtotal' => $lineSubtotal,
                    'itbis_porcentaje' => (float) $product->itbis_porcentaje,
                ];
                $product->decrement('stock', $quantity);
            }

            $discount = min(round((float) ($validated['descuento'] ?? 0), 2), $subtotal);
            $tax = 0;
            foreach ($details as &$detail) {
                $lineDiscount = $subtotal > 0
                    ? round($discount * (float) $detail['subtotal'] / $subtotal, 2)
                    : 0;
                $lineTax = round(((float) $detail['subtotal'] - $lineDiscount)
                    * (float) $detail['itbis_porcentaje'] / 100, 2);
                $detail['itbis'] = $lineTax;
                $detail['total'] = (float) $detail['subtotal'] - $lineDiscount + $lineTax;
                unset($detail['itbis_porcentaje']);
                $tax += $lineTax;
            }
            unset($detail);
            $total = round($subtotal - $discount + $tax, 2);
            $sale = StationerySale::query()->create([
                'numero_venta' => 'VEN-'.Str::upper(Str::random(10)),
                'fecha_venta' => $validated['fecha_venta'],
                'cliente_id' => $validated['cliente_id'] ?? null,
                'cuenta_financiera_id' => $financialAccount->id,
                'subtotal' => $subtotal,
                'descuento' => $discount,
                'itbis' => $tax,
                'total' => $total,
                'costo_total' => $cost,
                'estado' => 'confirmada',
                'observaciones' => $validated['observaciones'] ?? null,
                'asiento_contable_id' => null,
                'registrado_por' => $user->id,
            ]);
            $sale->details()->createMany($details);
            $accounting->recordStationerySale($user, $sale->load('financialAccount'));
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La venta fue registrada, descontó inventario y fue contabilizada.',
        ]);

        return to_route('stationery.index');
    }
}
