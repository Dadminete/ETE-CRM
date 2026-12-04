<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\SupabasePrivateStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request, SupabasePrivateStorage $storage): Response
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
                    'avatar' => $user->avatar_path !== null
                        ? $storage->temporaryUrl($user->avatar_path)
                        : null,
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
