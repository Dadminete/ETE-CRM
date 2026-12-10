<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_can_view_roles_and_permission_catalog(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator)
            ->get(route('security.roles.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('security/roles')
                ->where('roles.0.slug', 'administrator')
                ->has('permissionGroups'));

        $this->get(route('security.permissions.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('security/permissions')
                ->has('permissionGroups'));
    }

    public function test_role_permissions_can_be_configured_and_required_view_access_is_added(): void
    {
        $administrator = $this->createAdministrator();
        $manageClients = Permission::query()->where('name', 'clients.manage')->firstOrFail();

        $this->actingAs($administrator)
            ->post(route('security.roles.store'), [
                'name' => 'Supervisor',
                'description' => 'Administra clientes.',
                'permission_ids' => [$manageClients->id],
            ])
            ->assertRedirect(route('security.roles.index'));

        $role = Role::query()->where('slug', 'supervisor')->firstOrFail();

        $this->assertTrue($role->permissions()->where('permissions.name', 'clients.manage')->exists());
        $this->assertTrue($role->permissions()->where('permissions.name', 'clients.view')->exists());

        $viewServices = Permission::query()->where('name', 'services.view')->firstOrFail();

        $this->actingAs($administrator)
            ->patch(route('security.roles.update', $role), [
                'name' => 'Supervisor de Clientes',
                'description' => 'Administra clientes y consulta servicios.',
                'permission_ids' => [$manageClients->id, $viewServices->id],
            ])
            ->assertRedirect(route('security.roles.index'));

        $role->refresh();
        $this->assertSame('Supervisor de Clientes', $role->name);
        $this->assertTrue($role->permissions()->where('permissions.name', 'clients.view')->exists());
        $this->assertTrue($role->permissions()->where('permissions.name', 'services.view')->exists());
    }

    public function test_administrators_cannot_change_the_protected_administrator_role_or_disable_role_management(): void
    {
        $administrator = $this->createAdministrator();
        $role = Role::query()->where('slug', 'administrator')->firstOrFail();
        $permissionIds = $role->permissions()->pluck('permissions.id')->all();
        $roleManagementPermission = Permission::query()
            ->where('name', 'roles.manage')
            ->firstOrFail();

        $this->actingAs($administrator)
            ->patch(route('security.roles.update', $role), [
                'name' => $role->name,
                'description' => $role->description,
                'permission_ids' => $permissionIds,
            ])
            ->assertForbidden();

        $this->patch(route('security.permissions.status.update', $roleManagementPermission), [
            'is_active' => false,
        ])->assertForbidden();

        $this->assertTrue($roleManagementPermission->fresh()->is_active);
    }

    public function test_users_without_role_management_permission_cannot_open_security_pages(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('security.roles.index'))
            ->assertForbidden();

        $this->get(route('security.permissions.index'))
            ->assertForbidden();
    }

    public function test_reseeding_does_not_overwrite_custom_role_permissions(): void
    {
        $this->createAdministrator();
        $readOnly = Role::query()->where('slug', 'read-only')->firstOrFail();
        $clientsView = Permission::query()->where('name', 'clients.view')->firstOrFail();
        $readOnly->permissions()->detach($clientsView);

        $this->seed(RolePermissionSeeder::class);

        $this->assertFalse(
            $readOnly->fresh()->permissions()->where('permissions.name', 'clients.view')->exists(),
        );
    }

    private function createAdministrator(): User
    {
        $this->seed(RolePermissionSeeder::class);

        $administrator = User::factory()->create();
        $administrator->roles()->attach(
            Role::query()->where('slug', 'administrator')->firstOrFail(),
        );

        return $administrator;
    }
}
