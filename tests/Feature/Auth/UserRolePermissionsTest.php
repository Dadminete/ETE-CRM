<?php

namespace Tests\Feature\Auth;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_receives_permissions_from_an_active_role(): void
    {
        $permission = Permission::query()->create([
            'name' => 'clients.view',
            'label' => 'Ver clientes',
            'module' => 'clients',
        ]);
        $role = Role::query()->create([
            'name' => 'Operador',
            'slug' => 'operator',
        ]);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->assertTrue($user->hasRole('operator'));
        $this->assertTrue($user->hasPermissionTo('clients.view'));
    }

    public function test_expired_role_assignments_do_not_grant_access(): void
    {
        $permission = Permission::query()->create([
            'name' => 'clients.view',
            'label' => 'Ver clientes',
            'module' => 'clients',
        ]);
        $role = Role::query()->create([
            'name' => 'Operador',
            'slug' => 'operator',
        ]);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $user->roles()->attach($role, ['expires_at' => now()->subSecond()]);

        $this->assertFalse($user->hasRole('operator'));
        $this->assertFalse($user->hasPermissionTo('clients.view'));
    }

    public function test_database_seeder_creates_default_roles_without_a_demo_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('roles', ['slug' => 'administrator']);
        $this->assertDatabaseHas('roles', ['slug' => 'operator']);
        $this->assertDatabaseHas('roles', ['slug' => 'read-only']);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
