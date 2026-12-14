<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Requests\UpdateClientStatusRequest;
use App\Models\Client;
use App\Models\Plan;
use App\Models\Service;
use App\Models\Subscription;
use App\Services\ClientPhotoUrl;
use App\Services\SupabasePrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->hasPermissionTo('clients.manage'), 403);
        $canManageServices = $user->hasPermissionTo('services.manage');

        return Inertia::render('clients/create', [
            'statuses' => Client::query()
                ->whereNotNull('estado')
                ->distinct()
                ->orderBy('estado')
                ->pluck('estado')
                ->prepend('inactivo')
                ->prepend('activo')
                ->unique(fn (string $status): string => Str::lower($status))
                ->values(),
            'referralClients' => Client::query()
                ->orderBy('nombre')
                ->orderBy('apellidos')
                ->get(['id', 'codigo_cliente', 'nombre', 'apellidos']),
            'services' => $canManageServices
                ? Service::query()
                    ->where('activo', true)
                    ->orderBy('nombre')
                    ->get(['id', 'nombre', 'tipo', 'precio_base', 'moneda'])
                : [],
            'plans' => $canManageServices
                ? Plan::query()
                    ->where('activo', true)
                    ->orderBy('nombre')
                    ->get(['id', 'nombre', 'precio', 'moneda', 'bajada_mbps'])
                : [],
            'canManageServices' => $canManageServices,
        ]);
    }

    public function index(Request $request, ClientPhotoUrl $photoUrl): Response
    {
        $user = $request->user();
        abort_unless($user->hasPermissionTo('clients.view'), 403);
        $isInactiveListing = $request->routeIs('clients.inactive');

        $otherStatuses = Client::query()
            ->whereNotNull('estado')
            ->distinct()
            ->orderBy('estado')
            ->pluck('estado')
            ->map(fn (string $status): string => match (Str::lower(trim($status))) {
                'activo' => 'activo',
                'inactivo' => 'inactivo',
                default => trim($status),
            })
            ->filter(fn (string $status): bool => $status !== '')
            ->reject(fn (string $status): bool => in_array(Str::lower($status), ['activo', 'inactivo'], true))
            ->unique(fn (string $status): string => Str::lower($status))
            ->sortBy(fn (string $status): string => Str::lower($status))
            ->values();
        $statuses = collect(['activo', 'inactivo'])->merge($otherStatuses)->values();
        $statusOptions = $isInactiveListing
            ? $statuses->reject(fn (string $status): bool => Str::lower($status) === 'activo')->values()
            : $statuses;
        $allStatusesOption = $isInactiveListing ? 'all_non_active' : 'all';

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'string', Rule::in([...$statusOptions->all(), $allStatusesOption])],
            'sort' => ['nullable', Rule::in([
                'codigo_cliente',
                'cedula',
                'email',
                'fecha_ingreso',
                'nombre',
                'telefono',
            ])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', Rule::in(['10', '15', '25', '50'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $sort = $filters['sort'] ?? 'nombre';
        $direction = $filters['direction'] ?? 'asc';
        $perPage = (int) ($filters['per_page'] ?? 15);
        $status = $filters['estado'] ?? ($isInactiveListing ? 'all_non_active' : 'activo');
        $query = Client::query();
        $normalizedStatus = "LOWER(COALESCE(NULLIF(TRIM(estado), ''), 'activo'))";

        if ($isInactiveListing) {
            $query->whereRaw("{$normalizedStatus} <> ?", ['activo']);
        }

        if ($status !== $allStatusesOption) {
            $query->whereRaw("{$normalizedStatus} = ?", [Str::lower($status)]);
        }

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $query) use ($pattern): void {
                foreach (['codigo_cliente', 'nombre', 'apellidos', 'cedula', 'telefono', 'email'] as $column) {
                    $query->orWhereLike($column, $pattern);
                }
            });
        }

        return Inertia::render('clients/index', [
            'clients' => $query
                ->orderBy($sort, $direction)
                ->when($sort === 'nombre', fn (Builder $query) => $query->orderBy('apellidos', $direction))
                ->when($sort !== 'nombre', fn (Builder $query) => $query->orderBy('nombre')->orderBy('apellidos'))
                ->orderBy('id')
                ->paginate($perPage)
                ->withQueryString()
                ->through(fn (Client $client): array => [
                    'id' => $client->id,
                    'codigo_cliente' => $client->codigo_cliente,
                    'nombre' => $client->nombre,
                    'apellidos' => $client->apellidos,
                    'cedula' => $client->cedula,
                    'telefono' => $client->telefono,
                    'email' => $client->email,
                    'sexo' => $client->sexo,
                    'direccion' => $client->direccion,
                    'estado' => trim((string) $client->estado) ?: 'activo',
                    'fecha_ingreso' => $client->fecha_ingreso,
                    'photo_url' => $photoUrl->forClient($client),
                ]),
            'filters' => [
                'search' => $search,
                'estado' => $status,
                'sort' => $sort,
                'direction' => $direction,
                'per_page' => $perPage,
            ],
            'statuses' => $statusOptions,
            'listingScope' => $isInactiveListing ? 'inactive' : 'clients',
            'canManageClients' => $user->hasPermissionTo('clients.manage'),
        ]);
    }

    public function store(StoreClientRequest $request, SupabasePrivateStorage $storage): RedirectResponse
    {
        $validated = $request->validated();
        $subscriptions = $validated['subscriptions'] ?? [];
        abort_if(
            $subscriptions !== [] && ! $request->user()->hasPermissionTo('services.manage'),
            403,
        );

        $photoPath = $request->hasFile('photo')
            ? $storage->upload($request->file('photo'), 'clients')
            : null;

        $clientData = Arr::except($validated, ['photo', 'subscriptions']);
        $clientData = array_filter($clientData, fn (mixed $value): bool => $value !== null);
        if ($photoPath !== null) {
            $clientData['foto_path'] = $photoPath;
        }

        do {
            $clientData['codigo_cliente'] = 'CLI-'.Str::upper(Str::random(12));
        } while (Client::query()->where('codigo_cliente', $clientData['codigo_cliente'])->exists());

        $client = DB::transaction(function () use ($clientData, $subscriptions): Client {
            $client = Client::query()->create($clientData);

            foreach ($subscriptions as $subscription) {
                do {
                    $contractNumber = 'SUB-'.now()->format('Y').'-'.Str::upper(Str::random(10));
                } while (Subscription::query()->where('numero_contrato', $contractNumber)->exists());

                $client->subscriptions()->create([
                    'servicio_id' => $subscription['servicio_id'] ?? null,
                    'plan_id' => $subscription['plan_id'] ?? null,
                    'numero_contrato' => $contractNumber,
                    'fecha_inicio' => $subscription['fecha_inicio'],
                    'fecha_proximo_pago' => $subscription['fecha_proximo_pago'] ?? null,
                    'precio_mensual' => $subscription['precio_mensual'],
                    'dia_facturacion' => $subscription['dia_facturacion'],
                    'notas_servicio' => $subscription['notas_servicio'] ?? null,
                    'estado' => 'activo',
                ]);
            }

            return $client;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El cliente {$client->nombre} {$client->apellidos} fue creado correctamente. Código asignado: {$client->codigo_cliente}.",
        ]);

        return $this->redirectToIndex($request);
    }

    public function update(UpdateClientRequest $request, Client $client, SupabasePrivateStorage $storage): RedirectResponse
    {
        $validated = $request->validated();
        $oldPhotoPath = $client->foto_path;
        $newPhotoPath = $request->hasFile('photo')
            ? $storage->upload($request->file('photo'), 'clients')
            : $oldPhotoPath;

        DB::transaction(function () use ($client, $validated, $newPhotoPath): void {
            $client->fill([
                'cedula' => $validated['cedula'] ?? null,
                'nombre' => $validated['nombre'],
                'apellidos' => $validated['apellidos'],
                'telefono' => $validated['telefono'] ?? null,
                'email' => $validated['email'] ?? null,
                'foto_path' => $newPhotoPath,
            ]);
            $client->save();
        });

        if ($oldPhotoPath !== null && $oldPhotoPath !== $newPhotoPath) {
            $storage->delete($oldPhotoPath);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El cliente {$client->nombre} {$client->apellidos} fue actualizado correctamente.",
        ]);

        return $this->redirectToIndex($request);
    }

    public function updateStatus(UpdateClientStatusRequest $request, Client $client): RedirectResponse
    {
        $status = $request->validated('estado');
        $updates = ['estado' => $status];

        if ($status === 'inactivo') {
            $updates['motivo_estado'] = $request->validated('motivo');
        }

        $client->update($updates);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === 'inactivo'
                ? "El cliente {$client->nombre} {$client->apellidos} fue marcado como inactivo."
                : "El cliente {$client->nombre} {$client->apellidos} fue activado.",
        ]);

        return $this->redirectToIndex($request);
    }

    private function redirectToIndex(Request $request): RedirectResponse
    {
        $allowedQuery = array_intersect_key(
            $request->query(),
            array_flip(['search', 'estado', 'sort', 'direction', 'per_page', 'page']),
        );

        $route = $request->routeIs('clients.inactive') || $request->query('listing') === 'inactive'
            ? 'clients.inactive'
            : 'clients.index';

        return to_route($route, $allowedQuery);
    }
}
