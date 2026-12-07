<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePlanRequest;
use App\Models\Category;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServicePlanController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->hasPermissionTo('services.view'), 403);

        return Inertia::render('services/plans/index', [
            'plans' => Plan::query()
                ->with('category:id,nombre')
                ->orderBy('orden')
                ->orderBy('nombre')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Plan $plan): array => [
                    'id' => $plan->id,
                    'nombre' => $plan->nombre,
                    'descripcion' => $plan->descripcion,
                    'categoria_id' => $plan->categoria_id,
                    'categoria' => $plan->category?->nombre,
                    'precio' => $plan->precio,
                    'moneda' => $plan->moneda,
                    'subida_kbps' => $plan->subida_kbps,
                    'bajada_mbps' => $plan->bajada_mbps,
                    'detalles' => $plan->detalles ?? [],
                    'activo' => $plan->activo,
                    'orden' => $plan->orden,
                ]),
            'categories' => Category::query()
                ->orderBy('nombre')
                ->get(['id', 'nombre']),
            'canManage' => $user->hasPermissionTo('services.manage'),
        ]);
    }

    public function store(SavePlanRequest $request): RedirectResponse
    {
        $plan = Plan::query()->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El plan {$plan->nombre} fue creado.",
        ]);

        return to_route('services.plans.index');
    }

    public function update(SavePlanRequest $request, Plan $plan): RedirectResponse
    {
        $plan->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El plan {$plan->nombre} fue actualizado.",
        ]);

        return to_route('services.plans.index');
    }

    public function toggleStatus(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo('services.manage'), 403);
        $plan->update(['activo' => ! $plan->activo]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $plan->activo
                ? "El plan {$plan->nombre} fue activado."
                : "El plan {$plan->nombre} fue desactivado.",
        ]);

        return back();
    }
}
