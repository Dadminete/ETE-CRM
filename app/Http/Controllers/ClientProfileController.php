<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientEquipment;
use App\Models\Subscription;
use App\Services\ClientPhotoUrl;
use App\Services\SupabasePrivateStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ClientProfileController extends Controller
{
    public function show(
        Request $request,
        Client $client,
        ClientPhotoUrl $photoUrl,
        SupabasePrivateStorage $storage,
    ): Response {
        $user = $request->user();
        abort_unless($user->hasPermissionTo('clients.view'), 403);

        $canViewServices = $user->hasPermissionTo('services.view');
        $canViewInvoices = $user->hasPermissionTo('invoices.view');
        $canViewPayments = $user->hasPermissionTo('payments.view');
        $referrer = $client->referido_por !== null
            ? Client::query()->find($client->referido_por, ['id', 'codigo_cliente', 'nombre', 'apellidos'])
            : null;

        $subscriptions = $canViewServices
            ? $client->subscriptions()
                ->with([
                    'service.category:id,nombre',
                    'plan.category:id,nombre',
                ])
                ->orderByDesc('fecha_inicio')
                ->get()
                ->map(fn (Subscription $subscription): array => [
                    'id' => $subscription->id,
                    'numero_contrato' => $subscription->numero_contrato,
                    'servicio' => $subscription->service?->nombre,
                    'tipo_servicio' => $subscription->service?->tipo,
                    'categoria_servicio' => $subscription->service?->category?->nombre,
                    'plan' => $subscription->plan?->nombre,
                    'categoria_plan' => $subscription->plan?->category?->nombre,
                    'velocidad_subida_kbps' => $subscription->plan?->subida_kbps,
                    'velocidad_bajada_mbps' => $subscription->plan?->bajada_mbps,
                    'estado' => $subscription->estado,
                    'fecha_inicio' => $subscription->fecha_inicio,
                    'fecha_vencimiento' => $subscription->fecha_vencimiento,
                    'fecha_instalacion' => $subscription->fecha_instalacion,
                    'fecha_proximo_pago' => $subscription->fecha_proximo_pago,
                    'precio_mensual' => $subscription->precio_mensual,
                    'descuento_aplicado' => $subscription->descuento_aplicado,
                    'dia_facturacion' => $subscription->dia_facturacion,
                    'tipo_conexion' => $subscription->tipo_conexion,
                    'mikrotik_identificador' => $subscription->mikrotik_identificador,
                    'mikrotik_estado' => $subscription->mikrotik_estado,
                    'notas_instalacion' => $subscription->notas_instalacion,
                    'notas_servicio' => $subscription->notas_servicio,
                ])
            : collect();

        $equipments = $canViewServices
            ? $client->equipments()
                ->with('subscription:id,numero_contrato')
                ->orderBy('tipo')
                ->orderBy('marca')
                ->get()
                ->map(fn (ClientEquipment $equipment): array => [
                    'id' => $equipment->id,
                    'suscripcion_id' => $equipment->suscripcion_id,
                    'contrato' => $equipment->subscription?->numero_contrato,
                    'tipo' => $equipment->tipo,
                    'marca' => $equipment->marca,
                    'modelo' => $equipment->modelo,
                    'numero_serie' => $equipment->numero_serie,
                    'mac_address' => $equipment->mac_address,
                    'fecha_instalacion' => $equipment->fecha_instalacion,
                    'estado' => $equipment->estado,
                    'notas' => $equipment->notas,
                    'wifi_photo_url' => $equipment->foto_wifi_path !== null
                        ? $storage->temporaryUrl($equipment->foto_wifi_path)
                        : null,
                    'cpe_photo_url' => $equipment->foto_cpe_path !== null
                        ? $storage->temporaryUrl($equipment->foto_cpe_path)
                        : null,
                ])
            : collect();

        $contracts = $canViewServices
            ? DB::table('contratos')
                ->leftJoin('servicios', 'contratos.servicio_id', '=', 'servicios.id')
                ->where('contratos.cliente_id', $client->id)
                ->orderByDesc('contratos.fecha_inicio')
                ->get([
                    'contratos.id',
                    'contratos.numero_contrato',
                    'servicios.nombre as servicio',
                    'contratos.fecha_inicio',
                    'contratos.fecha_fin',
                    'contratos.estado',
                    'contratos.precio_mensual',
                    'contratos.direccion_instalacion',
                    'contratos.observaciones',
                ])
            : collect();

        $invoiceSummary = [
            'count' => 0,
            'total' => '0.00',
        ];
        $invoices = collect();
        $receivables = collect();

        if ($canViewInvoices) {
            $invoiceSummary = (array) DB::table('facturas_clientes')
                ->where('cliente_id', $client->id)
                ->selectRaw('COUNT(*) as count, COALESCE(SUM(total), 0) as total')
                ->first();

            $invoiceRecords = DB::table('facturas_clientes')
                ->where('cliente_id', $client->id)
                ->orderByDesc('fecha_factura')
                ->orderByDesc('numero_factura')
                ->get([
                    'id',
                    'numero_factura',
                    'tipo_factura',
                    'fecha_factura',
                    'fecha_vencimiento',
                    'periodo_facturado_inicio',
                    'periodo_facturado_fin',
                    'subtotal',
                    'descuento',
                    'itbis',
                    'total',
                    'estado',
                    'forma_pago',
                    'observaciones',
                ]);
            $invoiceDetails = DB::table('detalle_facturas')
                ->whereIn('factura_id', $invoiceRecords->pluck('id'))
                ->orderBy('orden')
                ->get([
                    'factura_id',
                    'concepto',
                    'cantidad',
                    'precio_unitario',
                    'descuento',
                    'impuesto',
                    'total',
                ])
                ->groupBy('factura_id');

            $invoices = $invoiceRecords->map(fn (object $invoice): array => [
                'id' => $invoice->id,
                'numero_factura' => $invoice->numero_factura,
                'tipo' => $invoice->tipo_factura,
                'fecha' => $invoice->fecha_factura,
                'fecha_vencimiento' => $invoice->fecha_vencimiento,
                'periodo_inicio' => $invoice->periodo_facturado_inicio,
                'periodo_fin' => $invoice->periodo_facturado_fin,
                'subtotal' => $invoice->subtotal,
                'descuento' => $invoice->descuento,
                'itbis' => $invoice->itbis,
                'total' => $invoice->total,
                'estado' => $invoice->estado,
                'forma_pago' => $invoice->forma_pago,
                'observaciones' => $invoice->observaciones,
                'detalles' => $invoiceDetails->get($invoice->id, collect())
                    ->map(fn (object $detail): array => [
                        'concepto' => $detail->concepto,
                        'cantidad' => $detail->cantidad,
                        'precio_unitario' => $detail->precio_unitario,
                        'descuento' => $detail->descuento,
                        'impuesto' => $detail->impuesto,
                        'total' => $detail->total,
                    ])
                    ->values(),
            ]);

            $receivables = DB::table('cuentas_por_cobrar')
                ->where('cliente_id', $client->id)
                ->orderByDesc('fecha_emision')
                ->get([
                    'id',
                    'numero_documento',
                    'fecha_emision',
                    'fecha_vencimiento',
                    'monto_original',
                    'monto_pendiente',
                    'moneda',
                    'estado',
                    'dias_vencido',
                ])
                ->map(fn (object $receivable): object => (object) [
                    ...get_object_vars($receivable),
                    'monto_original' => number_format((float) $receivable->monto_original, 2, '.', ''),
                    'monto_pendiente' => number_format((float) $receivable->monto_pendiente, 2, '.', ''),
                ]);
        }

        $payments = $canViewPayments
            ? DB::table('pagos_clientes')
                ->leftJoin(
                    'facturas_clientes',
                    'pagos_clientes.factura_id',
                    '=',
                    'facturas_clientes.id',
                )
                ->where('pagos_clientes.cliente_id', $client->id)
                ->orderByDesc('pagos_clientes.fecha_pago')
                ->orderByDesc('pagos_clientes.numero_pago')
                ->get([
                    'pagos_clientes.id',
                    'pagos_clientes.numero_pago',
                    'facturas_clientes.numero_factura',
                    'pagos_clientes.fecha_pago',
                    'pagos_clientes.monto',
                    'pagos_clientes.descuento',
                    'pagos_clientes.moneda',
                    'pagos_clientes.metodo_pago',
                    'pagos_clientes.numero_referencia',
                    'pagos_clientes.estado',
                    'pagos_clientes.observaciones',
                ])
            : collect();

        return Inertia::render('clients/show', [
            'client' => [
                'id' => $client->id,
                'codigo_cliente' => $client->codigo_cliente,
                'cedula' => $client->cedula,
                'nombre' => $client->nombre,
                'apellidos' => $client->apellidos,
                'telefono' => $client->telefono,
                'telefono_secundario' => $client->telefono_secundario,
                'email' => $client->email,
                'direccion' => $client->direccion,
                'sector_barrio' => $client->sector_barrio,
                'ciudad' => $client->ciudad,
                'provincia' => $client->provincia,
                'codigo_postal' => $client->codigo_postal,
                'coordenadas_lat' => $client->coordenadas_lat,
                'coordenadas_lng' => $client->coordenadas_lng,
                'fecha_suscripcion' => $client->fecha_suscripcion,
                'sexo' => $client->sexo,
                'photo_url' => $photoUrl->forClient($client),
                'contacto' => $client->contacto,
                'contacto_emergencia' => $client->contacto_emergencia,
                'telefono_emergencia' => $client->telefono_emergencia,
                'referencia_direccion' => $client->referencia_direccion,
                'tipo_cliente' => $client->tipo_cliente,
                'categoria_cliente' => $client->categoria_cliente,
                'estado' => $client->estado,
                'motivo_estado' => $client->motivo_estado,
                'limite_crediticio' => $client->limite_crediticio,
                'credito_disponible' => $client->credito_disponible,
                'dias_credito' => $client->dias_credito,
                'descuento_porcentaje' => $client->descuento_porcentaje,
                'notas' => $client->notas,
                'fecha_ingreso' => $client->fecha_ingreso,
                'created_at' => $client->created_at?->toISOString(),
                'updated_at' => $client->updated_at?->toISOString(),
                'referrer' => $referrer ? [
                    'id' => $referrer->id,
                    'codigo_cliente' => $referrer->codigo_cliente,
                    'nombre' => trim($referrer->nombre.' '.$referrer->apellidos),
                ] : null,
            ],
            'subscriptions' => $subscriptions,
            'equipments' => $equipments,
            'contracts' => $contracts,
            'invoices' => $invoices,
            'invoiceSummary' => $invoiceSummary,
            'payments' => $payments,
            'receivables' => $receivables,
            'access' => [
                'services' => $canViewServices,
                'invoices' => $canViewInvoices,
                'payments' => $canViewPayments,
            ],
        ]);
    }
}
