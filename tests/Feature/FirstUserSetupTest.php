<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FirstUserSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_visitors_without_users_are_sent_to_first_admin_setup(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->get('/')
            ->assertRedirect(route('setup.create'));

        $this->get(route('setup.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/first-admin'));
    }

    public function test_first_admin_can_be_created_once_with_confirmed_email(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->post(route('setup.store'), [
            'name' => 'ETE Administrator',
            'username' => 'ETE.Admin',
            'email' => 'ADMIN@example.com',
            'password' => 'Secure-password-123',
            'password_confirmation' => 'Secure-password-123',
            'confirm_email_ownership' => true,
        ])
            ->assertRedirect(route('login'));

        $administrator = User::query()->sole();

        $this->assertSame('ete.admin', $administrator->username);
        $this->assertSame('admin@example.com', $administrator->email);
        $this->assertNotNull($administrator->email_verified_at);
        $this->assertTrue(Hash::check('Secure-password-123', $administrator->password));
        $this->assertTrue($administrator->hasRole('administrator'));

        $this->get(route('setup.create'))->assertNotFound();
    }

    public function test_setup_is_unavailable_after_an_account_exists(): void
    {
        User::factory()->create();

        $this->get(route('setup.create'))->assertNotFound();
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_setup_is_not_accessible_from_non_local_addresses(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])
            ->get(route('setup.create'))
            ->assertNotFound();
    }

    public function test_first_admin_creation_requires_email_ownership_confirmation(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->from(route('setup.create'))
            ->post(route('setup.store'), [
                'name' => 'ETE Administrator',
                'username' => 'ete.admin',
                'email' => 'admin@example.com',
                'password' => 'Secure-password-123',
                'password_confirmation' => 'Secure-password-123',
                'confirm_email_ownership' => false,
            ])
            ->assertSessionHasErrors('confirm_email_ownership');

        $this->assertDatabaseCount('users', 0);
    }
}
