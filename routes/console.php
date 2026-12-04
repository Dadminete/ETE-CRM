<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('ete:user:create', function (): int {
    $name = $this->ask('Nombre completo');
    $username = Str::lower(trim((string) $this->ask('Usuario')));
    $email = Str::lower(trim((string) $this->ask('Correo electrónico')));
    $password = $this->secret('Contraseña (mínimo 12 caracteres)');
    $passwordConfirmation = $this->secret('Confirma la contraseña');

    $validator = Validator::make([
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'password' => $password,
        'password_confirmation' => $passwordConfirmation,
    ], [
        'name' => ['required', 'string', 'max:255'],
        'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'confirmed'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    if (! $this->confirm('¿Confirmaste que esta persona controla este email?', false)) {
        $this->error('Confirma el email antes de crear la cuenta.');

        return 1;
    }

    $isFirstUser = User::query()->doesntExist();
    $administratorRole = $isFirstUser
        ? Role::query()->where('slug', 'administrator')->first()
        : null;

    if ($isFirstUser && $administratorRole === null) {
        $this->error('Ejecuta php artisan db:seed antes de crear la primera cuenta.');

        return 1;
    }

    $user = User::create([
        'name' => $name,
        'username' => $username,
        'email' => $email,
        'password' => $password,
    ]);
    $user->email_verified_at = now();
    $user->save();

    if ($administratorRole !== null) {
        $user->roles()->attach($administratorRole);
        $this->info("Cuenta ETE creada para {$username} con rol Administrador.");
    } else {
        $this->info("Cuenta ETE creada para {$username}; todavía no tiene un rol asignado.");
    }

    return 0;
})->purpose('Crear una cuenta ETE desde la consola');

Artisan::command('ete:user:password-reset', function (): int {
    $identifier = Str::lower(trim((string) $this->ask('Usuario o correo electrónico')));
    $users = User::query()
        ->where(function ($query) use ($identifier) {
            $query->where('username', $identifier)
                ->orWhereRaw('LOWER(email) = ?', [$identifier]);
        })
        ->get();

    if ($users->count() !== 1) {
        $this->error('No se encontró una cuenta única con ese usuario o correo.');

        return 1;
    }

    $password = $this->secret('Nueva contraseña');
    $passwordConfirmation = $this->secret('Confirma la nueva contraseña');

    $validator = Validator::make([
        'password' => $password,
        'password_confirmation' => $passwordConfirmation,
    ], [
        'password' => ['required', 'string', Password::defaults(), 'confirmed'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $user = $users->sole();
    $user->forceFill(['password' => $password])->save();

    $this->info('La contraseña fue actualizada correctamente.');

    return 0;
})->purpose('Restablecer una contraseña desde la consola');
