<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasPermissionTo('users.view'), 403);

        return Inertia::render('users/index', [
            'users' => User::query()
                ->with('roles:id,name,slug')
                ->orderBy('name')
                ->paginate(10)
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                    'created_at' => $user->created_at?->toISOString(),
                    'role' => $user->roles->first()?->name,
                ]),
            'roles' => Role::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'description']),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($request, $validated): User {
            $role = Role::query()
                ->where('is_active', true)
                ->findOrFail($validated['role_id']);

            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => $validated['password'],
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
