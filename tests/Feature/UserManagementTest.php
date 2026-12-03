<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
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

        $this->actingAs(User::factory()->create())
            ->get(route('users.index'))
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
