<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\SupabasePrivateStorage;
use Illuminate\Http\Request;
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

        if ($user instanceof User) {
            $userData = $user->makeHidden('avatar_path')->toArray();
            $userData['avatar'] = $user->avatar_path !== null
                ? app(SupabasePrivateStorage::class)->temporaryUrl($user->avatar_path)
                : null;
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $userData,
                'canViewUsers' => $user?->hasPermissionTo('users.view') ?? false,
                'canViewClients' => $user?->hasPermissionTo('clients.view') ?? false,
                'canViewServices' => $user?->hasPermissionTo('services.view') ?? false,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
