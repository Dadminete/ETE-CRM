<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user?->hasPermissionTo('services.view'), 403);

        return Inertia::render('services/categories/index', [
            'categories' => Category::query()
                ->withCount(['services', 'plans'])
                ->orderBy('orden')
                ->orderBy('nombre')
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Category $category): array => [
                    'id' => $category->id,
                    'nombre' => $category->nombre,
                    'descripcion' => $category->descripcion,
                    'icono' => $category->icono,
                    'color' => $category->color,
                    'activo' => $category->activo,
                    'orden' => $category->orden,
                    'services_count' => $category->services_count,
                    'plans_count' => $category->plans_count,
                ]),
            'canManage' => $user->hasPermissionTo('services.manage'),
        ]);
    }

    public function store(SaveCategoryRequest $request): RedirectResponse
    {
        $category = Category::query()->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "La categoría {$category->nombre} fue creada.",
        ]);

        return to_route('services.categories.index');
    }

    public function update(SaveCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "La categoría {$category->nombre} fue actualizada.",
        ]);

        return to_route('services.categories.index');
    }

    public function toggleStatus(Request $request, Category $category): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo('services.manage'), 403);
        $category->update(['activo' => ! $category->activo]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $category->activo
                ? "La categoría {$category->nombre} fue activada."
                : "La categoría {$category->nombre} fue desactivada.",
        ]);

        return back();
    }
}
