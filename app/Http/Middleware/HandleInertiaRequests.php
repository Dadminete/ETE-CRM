<?php

namespace App\Http\Middleware;

use App\Models\BankInstitution;
use App\Models\Client;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Services\SupabasePrivateStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $userData = null;
        $canViewClients = $user?->hasPermissionTo('clients.view') ?? false;
        $canViewAccounting = $user?->hasPermissionTo('accounting.view') ?? false;
        $activeAccountId = $request->query('account');
        $activeBankId = $request->query('bank');

        if (is_string($activeAccountId) && $activeAccountId !== '') {
            $activeBankId = FinancialAccount::query()
                ->whereKey($activeAccountId)
                ->value('institucion_bancaria_id');
        }
        $inactiveClientsCount = $canViewClients
            ? Cache::remember(
                'sidebar.inactive_clients_count',
                now()->addMinute(),
                fn (): int => Client::query()
                    ->whereRaw('LOWER(estado) <> ?', ['activo'])
                    ->count(),
            )
            : null;

        if ($user instanceof User) {
            $userData = $user->makeHidden('avatar_path')->toArray();
            $userData['avatar'] = $user->avatar_path !== null
                ? app(SupabasePrivateStorage::class)->temporaryUrl($user->avatar_path)
                : null;
            $userData['role_label'] = $user->roles()
                ->where('roles.is_active', true)
                ->where(function ($query): void {
                    $query->whereNull('role_user.expires_at')
                        ->orWhere('role_user.expires_at', '>', now());
                })
                ->orderBy('roles.name')
                ->pluck('roles.name')
                ->implode(' · ') ?: 'Sin rol activo';
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $userData,
                'canViewDashboard' => $user?->hasPermissionTo('dashboard.view') ?? false,
                'canViewUsers' => $user?->hasPermissionTo('users.view') ?? false,
                'canManageUsers' => $user?->hasPermissionTo('users.manage') ?? false,
                'canManageRoles' => $user?->hasPermissionTo('roles.manage') ?? false,
                'canViewClients' => $canViewClients,
                'canManageClients' => $user?->hasPermissionTo('clients.manage') ?? false,
                'canViewServices' => $user?->hasPermissionTo('services.view') ?? false,
                'canViewAccounting' => $user?->hasPermissionTo('accounting.view') ?? false,
                'canViewInvoices' => $user?->hasPermissionTo('invoices.view') ?? false,
                'canViewStationery' => $user?->hasPermissionTo('stationery.view') ?? false,
                'canViewExpenses' => $user?->hasPermissionTo('expenses.view') ?? false,
                'inactiveClientsCount' => $inactiveClientsCount,
            ],
            'bankGroups' => $canViewAccounting
                ? BankInstitution::query()
                    ->where('activa', true)
                    ->whereHas('accounts', fn ($query) => $query->where('activa', true))
                    ->with(['accounts' => fn ($query) => $query
                        ->where('activa', true)
                        ->orderBy('tipo')
                        ->orderBy('nombre')])
                    ->orderBy('nombre')
                    ->get(['id', 'nombre'])
                    ->map(fn (BankInstitution $institution): array => [
                        'id' => $institution->id,
                        'nombre' => $institution->nombre,
                        'accounts' => $institution->accounts->map(fn ($account): array => [
                            'id' => $account->id,
                            'nombre' => $account->nombre,
                            'tipo' => $account->tipo,
                        ])->all(),
                    ])
                    ->all()
                : [],
            'activeBankId' => is_string($activeBankId) ? $activeBankId : null,
            'activeBankAccountId' => is_string($activeAccountId) ? $activeAccountId : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
