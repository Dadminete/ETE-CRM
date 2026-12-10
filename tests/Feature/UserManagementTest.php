<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\TestImage;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrators_can_view_the_user_directory(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator)
            ->get(route('users.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/index')
                ->has('users.data')
                ->where('roles.0.name', 'Administrador'));
    }

    public function test_administrators_can_view_user_profile_with_effective_permissions(): void
    {
        $administrator = $this->createAdministrator();
        $operator = Role::query()->where('slug', 'operator')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($operator);

        $this->actingAs($administrator)
            ->get(route('users.show', $user))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('users/show')
                ->where('user.id', $user->id)
                ->where('user.email', $user->email)
                ->where('roles.0.name', 'Operador')
                ->where('roles.0.assignment_is_active', true)
                ->has('permissionGroups')
                ->where('permissionGroups.0.label', 'Panel'));
    }

    public function test_administrators_can_update_user_roles_and_expiration(): void
    {
        $administrator = $this->createAdministrator();
        $operator = Role::query()->where('slug', 'operator')->firstOrFail();
        $readOnly = Role::query()->where('slug', 'read-only')->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($operator);

        $this->actingAs($administrator)
            ->patch(route('users.roles.update', $user), [
                'roles' => [$readOnly->id],
                'expires_at' => now()->addMonth()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('users.show', $user));

        $this->assertDatabaseMissing('role_user', [
            'role_id' => $operator->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('role_user', [
            'role_id' => $readOnly->id,
            'user_id' => $user->id,
            'assigned_by' => $administrator->id,
        ]);
        $this->assertNotNull($user->fresh()->roles()->firstOrFail()->pivot->expires_at);
    }

    public function test_last_role_manager_cannot_make_its_own_access_temporary(): void
    {
        $administrator = $this->createAdministrator();
        $administratorRole = Role::query()->where('slug', 'administrator')->firstOrFail();

        $this->actingAs($administrator)
            ->from(route('users.show', $administrator))
            ->patch(route('users.roles.update', $administrator), [
                'roles' => [$administratorRole->id],
                'expires_at' => now()->addMonth()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors('roles');

        $this->assertNull($administrator->fresh()->roles()->firstOrFail()->pivot->expires_at);
    }

    public function test_user_manager_without_role_management_cannot_create_a_privileged_user(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $userManagerRole = Role::query()->create([
            'name' => 'Gestor de usuarios',
            'slug' => 'user-manager-only',
        ]);
        $userManagerRole->permissions()->attach(
            Permission::query()
                ->whereIn('name', ['users.view', 'users.manage'])
                ->pluck('id'),
        );
        $user = User::factory()->create();
        $user->roles()->attach($userManagerRole);
        $readOnly = Role::query()->where('slug', 'read-only')->firstOrFail();

        $this->actingAs($user)
            ->post(route('users.store'), [
                'name' => 'Usuario de prueba',
                'username' => 'usuario.prueba',
                'email' => 'usuario@example.com',
                'password' => 'Secure-password-123',
                'password_confirmation' => 'Secure-password-123',
                'role_id' => $readOnly->id,
                'confirm_email_ownership' => true,
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'usuario@example.com']);
    }

    public function test_administrators_can_create_a_verified_user_with_a_role(): void
    {
        $administrator = $this->createAdministrator();
        $operator = Role::query()->where('slug', 'operator')->firstOrFail();

        $this->actingAs($administrator)
            ->post(route('users.store'), [
                'name' => 'María García',
                'username' => 'Maria.Garcia',
                'email' => 'MARIA@example.com',
                'password' => 'Secure-password-123',
                'password_confirmation' => 'Secure-password-123',
                'role_id' => $operator->id,
                'confirm_email_ownership' => true,
            ])
            ->assertRedirect(route('users.index'));

        $user = User::query()->where('username', 'maria.garcia')->firstOrFail();

        $this->assertSame('maria@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Secure-password-123', $user->password));
        $this->assertTrue($user->hasRole('operator'));
        $this->assertDatabaseHas('role_user', [
            'role_id' => $operator->id,
            'user_id' => $user->id,
            'assigned_by' => $administrator->id,
        ]);
    }

    public function test_administrators_can_upload_a_private_avatar_when_creating_a_user(): void
    {
        config([
            'services.supabase.url' => 'https://project-ref.supabase.co',
            'services.supabase.service_role_key' => 'test-storage-secret',
            'services.supabase.storage_bucket' => 'ete-crm-private',
        ]);
        Http::fake(['*' => Http::response([], 200)]);

        $administrator = $this->createAdministrator();
        $operator = Role::query()->where('slug', 'operator')->firstOrFail();

        $this->actingAs($administrator)
            ->post(route('users.store'), [
                'name' => 'María García',
                'username' => 'maria.garcia',
                'email' => 'maria@example.com',
                'password' => 'Secure-password-123',
                'password_confirmation' => 'Secure-password-123',
                'role_id' => $operator->id,
                'confirm_email_ownership' => true,
                'avatar' => TestImage::png('avatar.png'),
            ])
            ->assertRedirect(route('users.index'));

        $user = User::query()->where('username', 'maria.garcia')->firstOrFail();

        $this->assertStringStartsWith('users/', $user->avatar_path);
        Http::assertSent(fn (ClientRequest $request): bool => str_contains(
            $request->url(),
            '/storage/v1/object/ete-crm-private/users/',
        ) && $request->hasHeader('apikey', 'test-storage-secret')
            && $request->body() !== '');
    }

    public function test_user_creation_requires_confirmation_of_email_ownership(): void
    {
        $administrator = $this->createAdministrator();
        $operator = Role::query()->where('slug', 'operator')->firstOrFail();

        $this->actingAs($administrator)
            ->from(route('users.index'))
            ->post(route('users.store'), [
                'name' => 'María García',
                'username' => 'maria.garcia',
                'email' => 'maria@example.com',
                'password' => 'Secure-password-123',
                'password_confirmation' => 'Secure-password-123',
                'role_id' => $operator->id,
                'confirm_email_ownership' => false,
            ])
            ->assertSessionHasErrors('confirm_email_ownership');

        $this->assertDatabaseMissing('users', ['email' => 'maria@example.com']);
    }

    public function test_users_without_management_permissions_cannot_access_the_directory(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('users.index'))
            ->assertForbidden();

        $this->get(route('users.show', $user))
            ->assertForbidden();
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
