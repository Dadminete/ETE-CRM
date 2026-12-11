<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Http\Requests\UpdateRoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\RoleManagerGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleManagementController extends Controller
{
    private const MODULE_LABELS = [
        'dashboard' => 'Panel',
        'users' => 'Usuarios',
        'clients' => 'Clientes',
        'services' => 'Servicios',
        'billing' => 'Facturación',
        'accounting' => 'Contabilidad',
        'stationery' => 'Papelería',
        'expenses' => 'Gastos',
        'network' => 'Red',
    ];

    private const MODULE_ORDER = [
        'dashboard' => 1,
        'users' => 2,
        'clients' => 3,
        'services' => 4,
        'billing' => 5,
        'accounting' => 6,
        'stationery' => 7,
        'expenses' => 8,
        'network' => 9,
    ];

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasPermissionTo('roles.manage'), 403);

        return Inertia::render('security/roles', [
            'roles' => Role::query()
                ->with(['permissions' => fn (BelongsToMany $query) => $query
                    ->orderBy('module')
                    ->orderBy('label')])
                ->withCount('users')
                ->orderBy('name')
                ->get()
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'slug' => $role->slug,
                    'description' => $role->description,
                    'is_system' => $role->is_system,
                    'is_active' => $role->is_active,
                    'users_count' => $role->users_count,
                    'permission_ids' => $role->permissions->pluck('id')->values(),
                    'permissions' => $role->permissions->map(fn (Permission $permission): array => [
                        'id' => $permission->id,
                        'name' => $permission->name,
                        'label' => $permission->label,
                        'module' => $permission->module,
                    ])->values(),
                ]),
            'permissionGroups' => $this->activePermissionGroups(),
        ]);
    }

    public function permissions(Request $request): Response
    {
        abort_unless($request->user()?->hasPermissionTo('roles.manage'), 403);

        $groups = Permission::query()
            ->with('roles:id,name,slug,is_active')
            ->orderBy('module')
            ->orderBy('label')
            ->get()
            ->groupBy('module')
            ->map(fn (Collection $permissions, string $module): array => [
                'module' => $module,
                'label' => self::MODULE_LABELS[$module] ?? ucfirst($module),
                'permissions' => $permissions->map(fn (Permission $permission): array => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'label' => $permission->label,
                    'description' => $permission->description,
                    'is_active' => $permission->is_active,
                    'is_system' => $permission->is_system,
                    'roles' => $permission->roles->map(fn (Role $role): array => [
                        'id' => $role->id,
                        'name' => $role->name,
                        'is_active' => $role->is_active,
                    ])->values(),
                ])->values(),
            ])
            ->sortBy(fn (array $group): int => self::MODULE_ORDER[$group['module']] ?? 99)
            ->values();

        return Inertia::render('security/permissions', [
            'permissionGroups' => $groups,
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $slug = Str::slug($validated['name']);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'name' => 'El nombre debe incluir al menos una letra o un número.',
            ]);
        }

        if (Role::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Ya existe un rol con una clave similar.',
            ]);
        }

        $permissionIds = $this->includeRequiredViewPermissions($validated['permission_ids']);

        DB::transaction(function () use ($request, $validated, $slug, $permissionIds): void {
            $role = Role::query()->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
                'is_system' => false,
                'is_active' => true,
            ]);
            $this->syncPermissions($role, $permissionIds, $request->user()->getKey());
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El rol {$validated['name']} fue creado.",
        ]);

        return to_route('security.roles.index');
    }

    public function update(
        UpdateRoleRequest $request,
        Role $role,
        RoleManagerGuard $managerGuard,
    ): RedirectResponse {
        abort_if($role->slug === 'administrator', 403, 'El rol administrador está protegido.');

        $validated = $request->validated();
        $permissionIds = $this->includeRequiredViewPermissions($validated['permission_ids']);
        $roleManagementPermissionId = Permission::query()
            ->where('name', 'roles.manage')
            ->value('id');
        $currentlyManagesRoles = $role->permissions()
            ->where('permissions.name', 'roles.manage')
            ->where('permissions.is_active', true)
            ->exists();
        $willManageRoles = $roleManagementPermissionId !== null
            && in_array((int) $roleManagementPermissionId, $permissionIds, true);

        if ($currentlyManagesRoles && ! $willManageRoles) {
            $managerGuard->assertManagerRemains(exceptRoleId: $role->id);
        }

        DB::transaction(function () use ($request, $role, $validated, $permissionIds): void {
            $role->fill([
                ...array_intersect_key($validated, array_flip(['name', 'description'])),
                'description' => $validated['description'] ?? null,
            ])->save();
            $this->syncPermissions($role, $permissionIds, $request->user()->getKey());
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "El rol {$role->name} fue actualizado.",
        ]);

        return to_route('security.roles.index');
    }

    public function updateStatus(
        Request $request,
        Role $role,
        RoleManagerGuard $managerGuard,
    ): RedirectResponse {
        abort_if($role->is_system, 403, 'Los roles del sistema no se pueden desactivar.');

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if (! $validated['is_active'] && $role->permissions()
            ->where('permissions.name', 'roles.manage')
            ->where('permissions.is_active', true)
            ->exists()) {
            $managerGuard->assertManagerRemains(exceptRoleId: $role->id);
        }

        $role->update(['is_active' => $validated['is_active']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $role->is_active
                ? "El rol {$role->name} fue activado."
                : "El rol {$role->name} fue desactivado.",
        ]);

        return to_route('security.roles.index');
    }

    public function updatePermissionStatus(Request $request, Permission $permission): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo('roles.manage'), 403);
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        abort_if(
            $permission->name === 'roles.manage' && ! $validated['is_active'],
            403,
            'El permiso para administrar roles y permisos no se puede desactivar.',
        );
        $managePermissionByView = [
            'users.view' => 'users.manage',
            'clients.view' => 'clients.manage',
            'services.view' => 'services.manage',
            'invoices.view' => 'invoices.manage',
            'payments.view' => 'payments.record',
        ];
        $dependentManagePermission = $managePermissionByView[$permission->name] ?? null;

        if (
            ! $validated['is_active']
            && $dependentManagePermission !== null
            && Permission::query()
                ->where('name', $dependentManagePermission)
                ->where('is_active', true)
                ->whereHas('roles', fn (Builder $roles) => $roles->where('roles.is_active', true))
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'is_active' => "No puedes desactivar {$permission->label} mientras haya roles activos con {$dependentManagePermission}.",
            ]);
        }

        $permission->update(['is_active' => $validated['is_active']]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $permission->is_active
                ? "El permiso {$permission->label} fue activado."
                : "El permiso {$permission->label} fue desactivado.",
        ]);

        return to_route('security.permissions.index');
    }

    /**
     * @param  list<int|string>  $permissionIds
     * @return list<int>
     */
    private function includeRequiredViewPermissions(array $permissionIds): array
    {
        $selectedNames = Permission::query()
            ->whereIn('id', $permissionIds)
            ->where('is_active', true)
            ->pluck('name')
            ->all();

        $dependencies = [
            'users.manage' => 'users.view',
            'clients.manage' => 'clients.view',
            'services.manage' => 'services.view',
            'invoices.manage' => 'invoices.view',
            'payments.record' => 'payments.view',
        ];
        $viewPermissions = Permission::query()
            ->whereIn('name', array_values($dependencies))
            ->where('is_active', true)
            ->get(['id', 'name'])
            ->keyBy('name');

        foreach ($dependencies as $permission => $requiredView) {
            if (! in_array($permission, $selectedNames, true)) {
                continue;
            }

            if (! $viewPermissions->has($requiredView)) {
                throw ValidationException::withMessages([
                    'permission_ids' => "Activa primero el permiso {$requiredView}.",
                ]);
            }

            $permissionIds[] = $viewPermissions->get($requiredView)->id;
        }

        return array_values(array_unique(array_map('intval', $permissionIds)));
    }

    /**
     * @param  list<int|string>  $permissionIds
     */
    private function syncPermissions(Role $role, array $permissionIds, int $assignedBy): void
    {
        $assignments = collect($permissionIds)
            ->mapWithKeys(fn (int|string $id): array => [
                (int) $id => ['assigned_by' => $assignedBy],
            ])
            ->all();

        $role->permissions()->sync($assignments);
    }

    private function activePermissionGroups(): Collection
    {
        return Permission::query()
            ->where('is_active', true)
            ->orderBy('module')
            ->orderBy('label')
            ->get()
            ->groupBy('module')
            ->map(fn (Collection $permissions, string $module): array => [
                'module' => $module,
                'label' => self::MODULE_LABELS[$module] ?? ucfirst($module),
                'permissions' => $permissions->map(fn (Permission $permission): array => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'label' => $permission->label,
                    'description' => $permission->description,
                ])->values(),
            ])
            ->sortBy(fn (array $group): int => self::MODULE_ORDER[$group['module']] ?? 99)
            ->values();
    }
}
