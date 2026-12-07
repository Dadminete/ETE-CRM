<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveServiceRequest;
use App\Models\Category;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceCatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->hasPermissionTo('services.view'), 403);

        return Inertia::render('services/catalog/index', [
            'services' => Service::query()
                ->with('category:id,nombre')
                ->orderBy('orden')
                ->orderBy('nombre')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Service $service): array => [
                    'id' => $service->id,
                    'nombre' => $service->nombre,
                    'descripcion' => $service->descripcion,
                    'descripcion_corta' => $service->descripcion_corta,
                    'categoria_id' => $service->categoria_id,
                    'categoria' => $service->category?->nombre,
                    'tipo' => $service->tipo,
                    'es_recurrente' => $service->es_recurrente,
                    'requiere_plan' => $service->requiere_plan,
                    'precio_base' => $service->precio_base,
                    'moneda' => $service->moneda,
                    'unidad_tiempo' => $service->unidad_tiempo,
                    'imagen' => $service->imagen,
                    'caracteristicas' => $service->caracteristicas ?? [],
                    'activo' => $service->activo,
                    'destacado' => $service->destacado,
                    'orden' => $service->orden,
                ]),
            'categories' => Category::query()
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'canManage' => $user->hasPermissionTo('services.manage'),
        ]);
    }

    public function store(SaveServiceRequest $request): RedirectResponse
    {
        $service = Service::query()->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El servicio {$service->nombre} fue creado.",
        ]);

        return to_route('services.index');
    }

    public function update(SaveServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El servicio {$service->nombre} fue actualizado.",
        ]);

        return to_route('services.index');
    }

    public function toggleStatus(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo('services.manage'), 403);
        $service->update(['activo' => ! $service->activo]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $service->activo
                ? "El servicio {$service->nombre} fue activado."
                : "El servicio {$service->nombre} fue desactivado.",
        ]);

        return back();
    }
}
