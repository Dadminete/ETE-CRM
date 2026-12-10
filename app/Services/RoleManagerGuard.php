<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class RoleManagerGuard
{
    public function assertManagerRemains(
        ?int $exceptUserId = null,
        ?int $exceptRoleId = null,
        string $errorField = 'permission_ids',
    ): void {
        $managerExists = User::query()
            ->whereNotNull('email_verified_at')
            ->when($exceptUserId !== null, fn (Builder $query) => $query->whereKeyNot($exceptUserId))
            ->whereHas('roles', function (Builder $query) use ($exceptRoleId): void {
                $query->where('roles.is_active', true)
                    ->when($exceptRoleId !== null, fn (Builder $roles) => $roles->whereKeyNot($exceptRoleId))
                    ->whereNull('role_user.expires_at')
                    ->whereHas('permissions', fn (Builder $permissions) => $permissions
                        ->where('permissions.name', 'roles.manage')
                        ->where('permissions.is_active', true));
            })
            ->exists();

        if (! $managerExists) {
            throw ValidationException::withMessages([
                $errorField => 'No puedes quitar el último acceso activo para administrar roles y permisos.',
            ]);
        }
    }
}
