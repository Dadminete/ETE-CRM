<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientEquipmentRequest;
use App\Http\Requests\StoreClientSubscriptionRequest;
use App\Http\Requests\UpdateClientEquipmentPhotosRequest;
use App\Models\Client;
use App\Models\ClientEquipment;
use App\Models\Plan;
use App\Models\Service;
use App\Models\Subscription;
use App\Services\ClientPhotoUrl;
use App\Services\SupabasePrivateStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ClientEquipmentServicesController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user->hasPermissionTo('clients.view') && $user->hasPermissionTo('services.view'),
            403,
        );

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['search'] ?? '');
        $query = Client::query()
            ->whereRaw('LOWER(estado) = ?', ['activo'])
            ->withCount('subscriptions')
            ->withCount([
                'subscriptions as active_subscriptions_count' => fn (Builder $query) => $query
                    ->whereRaw('LOWER(estado) = ?', ['activo']),
            ])
            ->withCount('equipments');

        if ($search !== '') {
            $pattern = '%'.$search.'%';
            $query->where(function (Builder $query) use ($pattern): void {
                foreach (['codigo_cliente', 'nombre', 'apellidos', 'cedula', 'telefono'] as $column) {
                    $query->orWhereLike($column, $pattern);
                }
            });
        }

        return Inertia::render('clients/equipment-services/index', [
            'clients' => $query
                ->orderBy('nombre')
                ->orderBy('apellidos')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Client $client): array => [
                    'id' => $client->id,
                    'codigo_cliente' => $client->codigo_cliente,
                    'nombre' => $client->nombre,
                    'apellidos' => $client->apellidos,
                    'estado' => $client->estado,
                    'subscriptions_count' => $client->subscriptions_count,
                    'active_subscriptions_count' => $client->active_subscriptions_count,
                    'equipments_count' => $client->equipments_count,
                ]),
            'filters' => ['search' => $search],
        ]);
    }

    public function show(
        Request $request,
        Client $client,
        ClientPhotoUrl $photoUrl,
        SupabasePrivateStorage $storage,
    ): Response {
        $user = $request->user();
        abort_unless(
            $user->hasPermissionTo('clients.view') && $user->hasPermissionTo('services.view'),
            403,
        );

        $client->load([
            'subscriptions' => fn (HasMany $query) => $query
                ->with(['service:id,nombre,tipo', 'plan:id,nombre'])
                ->orderByDesc('fecha_inicio'),
            'equipments' => fn (HasMany $query) => $query
                ->with('subscription:id,numero_contrato')
                ->orderBy('tipo')
                ->orderBy('marca'),
        ]);

        return Inertia::render('clients/equipment-services/show', [
            'client' => [
                'id' => $client->id,
                'codigo_cliente' => $client->codigo_cliente,
                'nombre' => $client->nombre,
                'apellidos' => $client->apellidos,
                'telefono' => $client->telefono,
                'direccion' => $client->direccion,
                'sexo' => $client->sexo,
                'estado' => $client->estado,
                'photo_url' => $photoUrl->forClient($client),
            ],
            'subscriptions' => $client->subscriptions->map(fn (Subscription $subscription): array => [
                'id' => $subscription->id,
                'numero_contrato' => $subscription->numero_contrato,
                'servicio' => $subscription->service?->nombre,
                'tipo_servicio' => $subscription->service?->tipo,
                'plan' => $subscription->plan?->nombre,
                'estado' => $subscription->estado,
                'fecha_inicio' => $subscription->fecha_inicio,
                'fecha_proximo_pago' => $subscription->fecha_proximo_pago,
                'precio_mensual' => $subscription->precio_mensual,
                'mikrotik_identificador' => $subscription->mikrotik_identificador,
            ]),
            'equipments' => $client->equipments->map(fn (ClientEquipment $equipment): array => [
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
            ]),
            'services' => Service::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'tipo', 'precio_base']),
            'plans' => Plan::query()
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'precio', 'moneda', 'subida_kbps', 'bajada_mbps']),
            'canManage' => $user->hasPermissionTo('clients.manage')
                && $user->hasPermissionTo('services.manage'),
        ]);
    }

    public function storeSubscription(
        StoreClientSubscriptionRequest $request,
        Client $client,
    ): RedirectResponse {
        $validated = $request->validated();
        do {
            $contractNumber = 'SUB-'.now()->format('Y').'-'.Str::upper(Str::random(10));
        } while (Subscription::query()->where('numero_contrato', $contractNumber)->exists());

        $client->subscriptions()->create([
            'servicio_id' => $validated['servicio_id'] ?? null,
            'plan_id' => $validated['plan_id'] ?? null,
            'numero_contrato' => $contractNumber,
            'fecha_inicio' => $validated['fecha_inicio'],
            'fecha_proximo_pago' => $validated['fecha_proximo_pago'] ?? null,
            'precio_mensual' => $validated['precio_mensual'],
            'dia_facturacion' => $validated['dia_facturacion'],
            'notas_servicio' => $validated['notas_servicio'] ?? null,
            'estado' => 'activo',
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'La suscripción fue creada correctamente.',
        ]);

        return to_route('clients.equipment-services.show', $client);
    }

    public function storeEquipment(
        StoreClientEquipmentRequest $request,
        Client $client,
        SupabasePrivateStorage $storage,
    ): RedirectResponse {
        $validated = $request->validated();
        $wifiPhotoPath = $request->hasFile('wifi_photo')
            ? $storage->upload($request->file('wifi_photo'), 'equipment/wifi')
            : null;
        $cpePhotoPath = $request->hasFile('cpe_photo')
            ? $storage->upload($request->file('cpe_photo'), 'equipment/cpe')
            : null;
        unset($validated['wifi_photo'], $validated['cpe_photo']);

        DB::transaction(fn (): ClientEquipment => $client->equipments()->create([
            ...$validated,
            'estado' => 'activo',
            'foto_wifi_path' => $wifiPhotoPath,
            'foto_cpe_path' => $cpePhotoPath,
        ]));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'El equipo fue registrado correctamente.',
        ]);

        return to_route('clients.equipment-services.show', $client);
    }

    public function updateEquipmentPhotos(
        UpdateClientEquipmentPhotosRequest $request,
        Client $client,
        ClientEquipment $equipment,
        SupabasePrivateStorage $storage,
    ): RedirectResponse {
        $oldWifiPhotoPath = $equipment->foto_wifi_path;
        $oldCpePhotoPath = $equipment->foto_cpe_path;
        $newWifiPhotoPath = $request->hasFile('wifi_photo')
            ? $storage->upload($request->file('wifi_photo'), 'equipment/wifi')
            : $oldWifiPhotoPath;
        $newCpePhotoPath = $request->hasFile('cpe_photo')
            ? $storage->upload($request->file('cpe_photo'), 'equipment/cpe')
            : $oldCpePhotoPath;

        DB::transaction(function () use ($equipment, $newWifiPhotoPath, $newCpePhotoPath): void {
            $equipment->update([
                'foto_wifi_path' => $newWifiPhotoPath,
                'foto_cpe_path' => $newCpePhotoPath,
            ]);
        });

        if ($oldWifiPhotoPath !== null && $oldWifiPhotoPath !== $newWifiPhotoPath) {
            $storage->delete($oldWifiPhotoPath);
        }

        if ($oldCpePhotoPath !== null && $oldCpePhotoPath !== $newCpePhotoPath) {
            $storage->delete($oldCpePhotoPath);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Las fotos del equipo fueron actualizadas.',
        ]);

        return to_route('clients.equipment-services.show', $client);
    }
}
