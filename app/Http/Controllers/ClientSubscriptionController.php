<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;
use UnexpectedValueException;

class ClientSubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user->hasPermissionTo('clients.view') && $user->hasPermissionTo('services.view'),
            403,
        );

        $statuses = Subscription::query()
            ->whereNotNull('estado')
            ->distinct()
            ->orderBy('estado')
            ->pluck('estado')
            ->values();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'string', Rule::in(['all', ...$statuses->all()])],
            'per_page' => ['nullable', Rule::in(['10', '15', '25', '50'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['estado'] ?? 'all';
        $perPage = (int) ($filters['per_page'] ?? 15);
        $query = DB::table('suscripciones')
            ->join('clientes', 'suscripciones.cliente_id', '=', 'clientes.id')
            ->leftJoin('servicios', 'suscripciones.servicio_id', '=', 'servicios.id')
            ->leftJoin('planes', 'suscripciones.plan_id', '=', 'planes.id');

        if ($status !== 'all') {
            $query->whereRaw('LOWER(suscripciones.estado) = ?', [Str::lower($status)]);
        }

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $query) use ($pattern): void {
                foreach ([
                    'suscripciones.numero_contrato',
                    'clientes.codigo_cliente',
                    'clientes.nombre',
                    'clientes.apellidos',
                    'servicios.nombre',
                    'planes.nombre',
                ] as $column) {
                    $query->orWhereLike($column, $pattern);
                }
            });
        }

        $activeSubscriptions = Subscription::query()
            ->whereRaw('LOWER(estado) = ?', ['activo']);
        $today = today();
        $subscriptionPage = $query
            ->select([
                'suscripciones.id',
                'suscripciones.cliente_id',
                'suscripciones.numero_contrato',
                'suscripciones.fecha_inicio',
                'suscripciones.fecha_vencimiento',
                'suscripciones.fecha_proximo_pago',
                'suscripciones.estado',
                'suscripciones.precio_mensual',
                'clientes.codigo_cliente',
                'clientes.nombre as cliente_nombre',
                'clientes.apellidos as cliente_apellidos',
                'servicios.nombre as servicio',
                'planes.nombre as plan',
                DB::raw("COALESCE(planes.moneda, servicios.moneda, 'DOP') as moneda"),
            ])
            ->orderByRaw('CASE WHEN suscripciones.fecha_proximo_pago IS NULL THEN 1 ELSE 0 END')
            ->orderBy('suscripciones.fecha_proximo_pago')
            ->orderByDesc('suscripciones.fecha_inicio')
            ->paginate($perPage)
            ->withQueryString();
        $subscriptionPage->setCollection(collect(array_map(
            fn (mixed $subscription): array => $this->mapSubscription($subscription),
            $subscriptionPage->items(),
        )));

        return Inertia::render('clients/subscriptions', [
            'subscriptions' => $subscriptionPage,
            'filters' => [
                'search' => $search,
                'estado' => $status,
                'per_page' => $perPage,
            ],
            'statuses' => $statuses,
            'metrics' => [
                'total' => Subscription::query()->count(),
                'active' => (clone $activeSubscriptions)->count(),
                'upcoming' => (clone $activeSubscriptions)
                    ->whereBetween('fecha_proximo_pago', [
                        $today->toDateString(),
                        $today->copy()->addDays(7)->toDateString(),
                    ])
                    ->count(),
                'overdue' => (clone $activeSubscriptions)
                    ->whereDate('fecha_proximo_pago', '<', $today->toDateString())
                    ->count(),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function mapSubscription(mixed $subscription): array
    {
        if (! $subscription instanceof stdClass) {
            throw new UnexpectedValueException('The subscription query returned an invalid row.');
        }

        return [
            'id' => $subscription->id,
            'cliente_id' => $subscription->cliente_id,
            'codigo_cliente' => $subscription->codigo_cliente,
            'cliente' => trim($subscription->cliente_nombre.' '.$subscription->cliente_apellidos),
            'numero_contrato' => $subscription->numero_contrato,
            'servicio' => $subscription->servicio,
            'plan' => $subscription->plan,
            'fecha_inicio' => $subscription->fecha_inicio,
            'fecha_vencimiento' => $subscription->fecha_vencimiento,
            'fecha_proximo_pago' => $subscription->fecha_proximo_pago,
            'estado' => $subscription->estado,
            'precio_mensual' => (string) $subscription->precio_mensual,
            'moneda' => $subscription->moneda,
        ];
    }
}
