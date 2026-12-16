<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientInvoice;
use App\Models\ClientPayment;
use App\Models\FinancialAccount;
use App\Models\Receivable;
use App\Models\User;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('invoices.view'), 403);

        $today = today();
        $pastDueReceivables = Receivable::query()
            ->where('monto_pendiente', '>', 0)
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<=', $today->copy()->subDays(5)->toDateString());

        return Inertia::render('billing/invoices', [
            'clients' => Client::query()->where('estado', 'activo')->orderBy('nombre')->get(['id', 'codigo_cliente', 'nombre', 'apellidos']),
            'financialAccounts' => FinancialAccount::query()
                ->where('activa', true)
                ->whereIn('tipo', ['caja', 'ahorro', 'digital'])
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tipo', 'moneda']),
            'invoices' => ClientInvoice::query()
                ->with('client:id,codigo_cliente,nombre,apellidos')
                ->orderByDesc('fecha_factura')
                ->limit(50)
                ->get()
                ->map(fn (ClientInvoice $invoice): array => [
                    'id' => $invoice->id,
                    'numero_factura' => $invoice->numero_factura,
                    'cliente' => trim($invoice->client?->nombre.' '.$invoice->client?->apellidos),
                    'fecha_factura' => $invoice->fecha_factura->toDateString(),
                    'fecha_vencimiento' => $invoice->fecha_vencimiento?->toDateString(),
                    'total' => $invoice->total,
                    'estado' => $invoice->estado,
                ]),
            'receivables' => Receivable::query()
                ->where('monto_pendiente', '>', 0)
                ->orderBy('fecha_vencimiento')
                ->limit(50)
                ->get(),
            'pastDueReceivables' => (clone $pastDueReceivables)
                ->with('client:id,codigo_cliente,nombre,apellidos,telefono,email')
                ->orderBy('fecha_vencimiento')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Receivable $receivable): array => [
                    'id' => $receivable->id,
                    'factura_id' => $receivable->factura_id,
                    'numero_documento' => $receivable->numero_documento,
                    'cliente_id' => $receivable->cliente_id,
                    'codigo_cliente' => $receivable->client->codigo_cliente,
                    'cliente' => trim($receivable->client->nombre.' '.$receivable->client->apellidos),
                    'telefono' => $receivable->client->telefono,
                    'email' => $receivable->client->email,
                    'fecha_vencimiento' => $receivable->fecha_vencimiento?->toDateString(),
                    'dias_vencido' => $receivable->fecha_vencimiento?->diffInDays($today) ?? 0,
                    'monto_pendiente' => $receivable->monto_pendiente,
                ]),
            'pastDueMetrics' => [
                'clients' => (clone $pastDueReceivables)->distinct()->count('cliente_id'),
                'invoices' => (clone $pastDueReceivables)->count(),
                'balance' => (clone $pastDueReceivables)->sum('monto_pendiente'),
            ],
            'canManage' => $user->hasPermissionTo('invoices.manage'),
            'canRecordPayments' => $user->hasPermissionTo('payments.record'),
        ]);
    }

    public function store(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('invoices.manage'), 403);

        $validated = $request->validate([
            'cliente_id' => ['required', 'uuid', 'exists:clientes,id'],
            'fecha_factura' => ['required', 'date'],
            'fecha_vencimiento' => ['nullable', 'date', 'after_or_equal:fecha_factura'],
            'tipo_factura' => ['required', 'string', 'max:20'],
            'forma_pago' => ['nullable', 'string', 'max:20'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.concepto' => ['required', 'string', 'max:255'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'items.*.precio_unitario' => ['required', 'numeric', 'gte:0'],
            'items.*.descuento' => ['required', 'numeric', 'gte:0'],
            'items.*.itbis_porcentaje' => ['required', 'numeric', 'between:0,100'],
        ]);

        $subtotal = 0;
        $discount = 0;
        $tax = 0;
        $details = [];

        foreach ($validated['items'] as $index => $item) {
            $lineSubtotal = round((float) $item['cantidad'] * (float) $item['precio_unitario'], 2);
            $lineDiscount = min(round((float) $item['descuento'], 2), $lineSubtotal);
            $lineTax = round(($lineSubtotal - $lineDiscount) * (float) $item['itbis_porcentaje'] / 100, 2);
            $lineTotal = $lineSubtotal - $lineDiscount + $lineTax;
            $subtotal += $lineSubtotal;
            $discount += $lineDiscount;
            $tax += $lineTax;
            $details[] = [
                'concepto' => $item['concepto'],
                'cantidad' => $item['cantidad'],
                'precio_unitario' => $item['precio_unitario'],
                'subtotal' => $lineSubtotal,
                'descuento' => $lineDiscount,
                'impuesto' => $lineTax,
                'total' => $lineTotal,
                'orden' => $index,
            ];
        }

        $total = round($subtotal - $discount + $tax, 2);

        DB::transaction(function () use ($user, $validated, $details, $subtotal, $discount, $tax, $total, $accounting): void {
            $invoice = ClientInvoice::query()->create([
                'numero_factura' => 'FAC-'.Str::upper(Str::random(10)),
                'cliente_id' => $validated['cliente_id'],
                'tipo_factura' => $validated['tipo_factura'],
                'fecha_factura' => $validated['fecha_factura'],
                'fecha_vencimiento' => $validated['fecha_vencimiento'] ?? null,
                'subtotal' => $subtotal,
                'descuento' => $discount,
                'itbis' => $tax,
                'total' => $total,
                'estado' => 'pendiente',
                'forma_pago' => $validated['forma_pago'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'facturada_por' => $user->id,
            ]);
            $invoice->details()->createMany($details);
            Receivable::query()->create([
                'factura_id' => $invoice->id,
                'cliente_id' => $invoice->cliente_id,
                'numero_documento' => $invoice->numero_factura,
                'fecha_emision' => $invoice->fecha_factura,
                'fecha_vencimiento' => $invoice->fecha_vencimiento,
                'monto_original' => $invoice->total,
                'monto_pendiente' => $invoice->total,
                'moneda' => 'DOP',
                'estado' => 'pendiente',
                'dias_vencido' => 0,
            ]);
            $accounting->recordInvoice($user, $invoice);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La factura fue creada y contabilizada.',
        ]);

        return to_route('invoices.index');
    }

    public function storePayment(Request $request, AccountingService $accounting): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasPermissionTo('payments.record'), 403);

        $validated = $request->validate([
            'factura_id' => ['required', 'uuid', 'exists:facturas_clientes,id'],
            'cuenta_financiera_id' => ['required', 'uuid', 'exists:cuentas_financieras,id'],
            'fecha_pago' => ['required', 'date'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'descuento' => ['nullable', 'numeric', 'gte:0'],
            'metodo_pago' => ['required', 'string', 'max:30'],
            'numero_referencia' => ['nullable', 'string', 'max:50'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);

        $invoice = ClientInvoice::query()
            ->with('receivables')
            ->whereKey($validated['factura_id'])
            ->firstOrFail();
        $receivable = $invoice->receivables()->where('monto_pendiente', '>', 0)->lockForUpdate()->first();
        $financialAccount = FinancialAccount::query()
            ->whereKey($validated['cuenta_financiera_id'])
            ->where('activa', true)
            ->whereIn('tipo', ['caja', 'ahorro', 'digital'])
            ->first();
        $discount = round((float) ($validated['descuento'] ?? 0), 2);
        $amount = round((float) $validated['monto'], 2);

        if (! $receivable instanceof Receivable || ! $financialAccount instanceof FinancialAccount) {
            throw ValidationException::withMessages(['factura_id' => 'La factura o la cuenta financiera no están disponibles.']);
        }

        if ($amount + $discount > (float) $receivable->monto_pendiente + 0.009) {
            throw ValidationException::withMessages(['monto' => 'El pago excede el saldo pendiente de la factura.']);
        }

        DB::transaction(function () use ($user, $invoice, $receivable, $financialAccount, $validated, $amount, $discount, $accounting): void {
            $payment = ClientPayment::query()->create([
                'factura_id' => $invoice->id,
                'cliente_id' => $invoice->cliente_id,
                'numero_pago' => 'PAG-'.Str::upper(Str::random(10)),
                'fecha_pago' => $validated['fecha_pago'],
                'monto' => $amount,
                'descuento' => $discount,
                'moneda' => $financialAccount->moneda,
                'metodo_pago' => $validated['metodo_pago'],
                'numero_referencia' => $validated['numero_referencia'] ?? null,
                'estado' => 'confirmado',
                'observaciones' => $validated['observaciones'] ?? null,
                'recibido_por' => $user->id,
            ]);

            $pending = round((float) $receivable->monto_pendiente - $amount - $discount, 2);
            $receivable->update([
                'monto_pendiente' => $pending,
                'estado' => $pending <= 0 ? 'pagada' : 'parcial',
                'dias_vencido' => 0,
            ]);
            $invoice->update(['estado' => $pending <= 0 ? 'pagada' : 'parcial']);
            $accounting->recordPayment($user, $payment, $financialAccount);
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'El pago fue aplicado y contabilizado.',
        ]);

        return to_route('invoices.index');
    }
}
