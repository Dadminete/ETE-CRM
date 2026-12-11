<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRolesRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleManagerGuard;
use App\Services\SupabasePrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    private const PERMISSION_MODULE_LABELS = [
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

    private const PERMISSION_MODULE_ORDER = [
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

    public function index(Request $request, SupabasePrivateStorage $storage): Response
    {
        abort_unless($request->user()?->hasPermissionTo('users.view'), 403);

        return Inertia::render('users/index', [
            'users' => User::query()
                ->with('roles:id,name,slug,is_active')
                ->orderBy('name')
                ->paginate(10)
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'avatar' => $user->avatar_path !== null
                        ? $storage->temporaryUrl($user->avatar_path)
                        : null,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                    'created_at' => $user->created_at?->toISOString(),
                    'role' => $user->roles
                        ->first(fn (Role $role): bool => $role->is_active
                            && ($role->pivot->expires_at === null
                                || Carbon::parse($role->pivot->expires_at)->isFuture()))
                        ?->name,
                ]),
            'roles' => $request->user()->hasPermissionTo('users.manage')
                && $request->user()->hasPermissionTo('roles.manage')
                ? Role::query()
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'description'])
                : [],
            'canCreateUsers' => $request->user()->hasPermissionTo('users.manage')
                && $request->user()->hasPermissionTo('roles.manage'),
        ]);
    }

    public function show(Request $request, User $user, SupabasePrivateStorage $storage): Response
    {
        abort_unless($request->user()?->hasPermissionTo('users.view'), 403);

        $user->load('roles.permissions');
        $isAssignmentActive = static fn (Role $role): bool => $role->is_active
            && ($role->pivot->expires_at === null || Carbon::parse($role->pivot->expires_at)->isFuture());
        $activeRoles = $user->roles->filter(
            $isAssignmentActive,
        );
        $permissions = $activeRoles
            ->flatMap(fn (Role $role) => $role->permissions->where('is_active', true))
            ->unique('id')
            ->sortBy(fn (Permission $permission): string => sprintf(
                '%02d-%s',
                self::PERMISSION_MODULE_ORDER[$permission->module] ?? 99,
                $permission->label,
            ))
            ->groupBy('module')
            ->map(fn (Collection $modulePermissions, string $module): array => [
                'module' => $module,
                'label' => self::PERMISSION_MODULE_LABELS[$module] ?? ucfirst($module),
                'permissions' => $modulePermissions->map(fn ($permission): array => [
                    'name' => $permission->name,
                    'label' => $permission->label,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('users/show', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'avatar' => $user->avatar_path !== null
                    ? $storage->temporaryUrl($user->avatar_path)
                    : null,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'created_at' => $user->created_at?->toISOString(),
                'updated_at' => $user->updated_at?->toISOString(),
            ],
            'roles' => $user->roles
                ->map(fn (Role $role): array => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'description' => $role->description,
                    'is_active' => $role->is_active,
                    'assigned_at' => $role->pivot->created_at?->toISOString(),
                    'expires_at' => $role->pivot->expires_at !== null
                        ? Carbon::parse($role->pivot->expires_at)->toISOString()
                        : null,
                    'assignment_is_active' => $isAssignmentActive($role),
                ])
                ->values(),
            'permissionGroups' => $permissions,
            'availableRoles' => $request->user()?->hasPermissionTo('users.manage')
                && $request->user()->hasPermissionTo('roles.manage')
                ? Role::query()->where('is_active', true)->orderBy('name')->get(['id', 'name'])
                : [],
            'canAssignRoles' => ($request->user()?->hasPermissionTo('users.manage') ?? false)
                && ($request->user()?->hasPermissionTo('roles.manage') ?? false),
        ]);
    }

    public function updateRoles(
        UpdateUserRolesRequest $request,
        User $user,
        RoleManagerGuard $managerGuard,
    ): RedirectResponse {
        $validated = $request->validated();
        $roles = Role::query()
            ->where('is_active', true)
            ->whereIn('id', $validated['roles'])
            ->with('permissions')
            ->get();
        $willManageRoles = $roles->contains(fn (Role $role): bool => $role->permissions->contains(
            fn ($permission): bool => $permission->name === 'roles.manage' && $permission->is_active,
        ));
        $expiresAt = $validated['expires_at'] ?? null;
        $currentlyManagesRoles = $user->hasPermissionTo('roles.manage');

        if (
            ($currentlyManagesRoles && ! $willManageRoles)
            || ($willManageRoles && $expiresAt !== null)
        ) {
            $managerGuard->assertManagerRemains(
                exceptUserId: $user->id,
                errorField: 'roles',
            );
        }

        $assignments = $roles->mapWithKeys(fn (Role $role): array => [
            $role->id => [
                'assigned_by' => $request->user()->getKey(),
                'expires_at' => $expiresAt,
            ],
        ])->all();

        $user->roles()->sync($assignments);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Los roles de {$user->name} fueron actualizados.",
        ]);

        return to_route('users.show', $user);
    }

    public function store(StoreUserRequest $request, SupabasePrivateStorage $storage): RedirectResponse
    {
        $validated = $request->validated();
        $avatarPath = $request->hasFile('avatar')
            ? $storage->upload($request->file('avatar'), 'users')
            : null;

        $user = DB::transaction(function () use ($request, $validated, $avatarPath): User {
            $role = Role::query()
                ->where('is_active', true)
                ->findOrFail($validated['role_id']);

            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'avatar_path' => $avatarPath,
            ]);
            $user->email_verified_at = now();
            $user->save();

            $user->roles()->attach($role, [
                'assigned_by' => $request->user()->getKey(),
            ]);

            return $user;
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "La cuenta de {$user->name} fue creada correctamente.",
        ]);

        return to_route('users.index');
    }
}
