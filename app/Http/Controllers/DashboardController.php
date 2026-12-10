<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user?->hasPermissionTo('dashboard.view')) {
            return Inertia::render('dashboard');
        }

        if ($user?->hasPermissionTo('clients.view')) {
            return to_route('clients.index');
        }

        if ($user?->hasPermissionTo('users.view')) {
            return to_route('users.index');
        }

        if ($user?->hasPermissionTo('services.view')) {
            return to_route('services.index');
        }

        if ($user?->hasPermissionTo('roles.manage')) {
            return to_route('security.roles.index');
        }

        abort(403);
    }
}
