<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ClientEquipment;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ClientDashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->hasPermissionTo('clients.view'), 403);

        $canViewServices = $user->hasPermissionTo('services.view');
        $canViewInvoices = $user->hasPermissionTo('invoices.view');
        $canViewPayments = $user->hasPermissionTo('payments.view');
        $today = today();

        $activeSubscriptionsQuery = static fn (Builder $query): Builder => $query
            ->whereRaw('LOWER(estado) = ?', ['activo']);

        $serviceMetrics = null;

        if ($canViewServices) {
            $activeSubscriptions = Subscription::query()
                ->whereRaw('LOWER(estado) = ?', ['activo']);
            $upcomingPayments = DB::table('suscripciones')
                ->join('clientes', 'suscripciones.cliente_id', '=', 'clientes.id')
                ->leftJoin('servicios', 'suscripciones.servicio_id', '=', 'servicios.id')
                ->leftJoin('planes', 'suscripciones.plan_id', '=', 'planes.id')
                ->whereRaw('LOWER(suscripciones.estado) = ?', ['activo'])
                ->whereBetween('suscripciones.fecha_proximo_pago', [
                    $today->toDateString(),
                    $today->copy()->addDays(7)->toDateString(),
                ])
                ->orderBy('suscripciones.fecha_proximo_pago')
                ->limit(6)
                ->get([
                    'suscripciones.id',
                    'suscripciones.numero_contrato',
                    'suscripciones.fecha_proximo_pago',
                    'clientes.id as cliente_id',
                    'clientes.codigo_cliente',
                    'clientes.nombre',
                    'clientes.apellidos',
                    DB::raw("COALESCE(servicios.nombre, planes.nombre, 'Suscripción') as servicio"),
                ])
                ->map(fn (object $subscription): array => [
                    'id' => $subscription->id,
                    'numero_contrato' => $subscription->numero_contrato,
                    'fecha_proximo_pago' => $subscription->fecha_proximo_pago,
                    'cliente_id' => $subscription->cliente_id,
                    'codigo_cliente' => $subscription->codigo_cliente,
                    'cliente' => trim($subscription->nombre.' '.$subscription->apellidos),
                    'servicio' => $subscription->servicio,
                ])
                ->values();

            $serviceMetrics = [
                'activeSubscriptions' => (clone $activeSubscriptions)->count(),
                'clientsWithActiveSubscriptions' => Client::query()
                    ->whereHas('subscriptions', $activeSubscriptionsQuery)
                    ->count(),
                'equipmentCount' => ClientEquipment::query()->count(),
                'overdueSubscriptions' => (clone $activeSubscriptions)
                    ->whereDate('fecha_proximo_pago', '<', $today->toDateString())
                    ->count(),
                'upcomingPayments' => $upcomingPayments,
            ];
        }

        $receivables = $canViewInvoices
            ? DB::table('cuentas_por_cobrar')
                ->where('monto_pendiente', '>', 0)
                ->select('moneda')
                ->selectRaw('COUNT(*) as count, SUM(monto_pendiente) as amount')
                ->groupBy('moneda')
                ->orderBy('moneda')
                ->get()
                ->map(fn (object $row): array => [
                    'currency' => $row->moneda,
                    'count' => (int) $row->count,
                    'amount' => (string) $row->amount,
                ])
                ->values()
            : null;

        $monthlyPayments = $canViewPayments
            ? DB::table('pagos_clientes')
                ->whereRaw('LOWER(estado) = ?', ['confirmado'])
                ->whereBetween('fecha_pago', [
                    $today->copy()->startOfMonth()->toDateString(),
                    $today->copy()->endOfMonth()->toDateString(),
                ])
                ->select('moneda')
                ->selectRaw('COUNT(*) as count, SUM(monto) as amount')
                ->groupBy('moneda')
                ->orderBy('moneda')
                ->get()
                ->map(fn (object $row): array => [
                    'currency' => $row->moneda,
                    'count' => (int) $row->count,
                    'amount' => (string) $row->amount,
                ])
                ->values()
            : null;

        $recentClients = Client::query()
            ->orderByDesc('fecha_ingreso')
            ->limit(6)
            ->get(['id', 'codigo_cliente', 'nombre', 'apellidos', 'estado', 'fecha_ingreso'])
            ->map(fn (Client $client): array => [
                'id' => $client->id,
                'codigo_cliente' => $client->codigo_cliente,
                'nombre' => trim($client->nombre.' '.$client->apellidos),
                'estado' => $client->estado,
                'fecha_ingreso' => $client->fecha_ingreso !== null
                    ? Carbon::parse($client->fecha_ingreso)->toDateString()
                    : null,
            ])
            ->values();

        $statusBreakdown = Client::query()
            ->selectRaw('LOWER(estado) as status, COUNT(*) as count')
            ->groupByRaw('LOWER(estado)')
            ->orderByDesc('count')
            ->get()
            ->map(fn (object $row): array => [
                'status' => $row->status,
                'label' => Str::of($row->status)->replace('_', ' ')->title()->toString(),
                'count' => (int) $row->count,
            ])
            ->values();

        $categoryBreakdown = Client::query()
            ->selectRaw("COALESCE(NULLIF(LOWER(TRIM(categoria_cliente)), ''), 'sin_categoria') as category, COUNT(*) as count")
            ->groupByRaw("COALESCE(NULLIF(LOWER(TRIM(categoria_cliente)), ''), 'sin_categoria')")
            ->orderByDesc('count')
            ->get()
            ->map(fn (object $row): array => [
                'category' => $row->category,
                'label' => Str::of($row->category)->replace('_', ' ')->title()->toString(),
                'count' => (int) $row->count,
            ])
            ->values();

        return Inertia::render('clients/dashboard', [
            'metrics' => [
                'totalClients' => Client::query()->count(),
                'activeClients' => Client::query()
                    ->whereRaw('LOWER(estado) = ?', ['activo'])
                    ->count(),
                'inactiveClients' => Client::query()
                    ->whereRaw('LOWER(estado) <> ?', ['activo'])
                    ->count(),
                'newThisMonth' => Client::query()
                    ->whereBetween('fecha_ingreso', [
                        $today->copy()->startOfMonth(),
                        $today->copy()->endOfMonth(),
                    ])
                    ->count(),
            ],
            'statusBreakdown' => $statusBreakdown,
            'categoryBreakdown' => $categoryBreakdown,
            'recentClients' => $recentClients,
            'services' => $serviceMetrics,
            'receivables' => $receivables,
            'monthlyPayments' => $monthlyPayments,
        ]);
    }
}
