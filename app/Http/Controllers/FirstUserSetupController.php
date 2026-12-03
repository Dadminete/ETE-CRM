<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateFirstUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class FirstUserSetupController extends Controller
{
    public function create(Request $request): Response
    {
        $this->ensureSetupIsAvailable($request);

        abort_unless(
            Role::query()->where('slug', 'administrator')->where('is_active', true)->exists(),
            503,
            'Ejecuta php artisan db:seed antes de configurar el acceso inicial.',
        );

        return Inertia::render('auth/first-admin');
    }

    public function store(CreateFirstUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $administratorRole = Role::query()
                ->where('slug', 'administrator')
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();

            abort_if(User::query()->exists(), 404);

            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->email_verified_at = now();
            $user->save();
            $user->roles()->attach($administratorRole);
        });

        return to_route('login')
            ->with('status', 'Administrador creado. Ya puedes iniciar sesión.');
    }

    private function ensureSetupIsAvailable(Request $request): void
    {
        abort_unless(in_array($request->ip(), ['127.0.0.1', '::1'], true), 404);
        abort_if(User::query()->exists(), 404);
    }
}
