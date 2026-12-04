<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_be_created_from_the_console_with_a_verified_email(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->artisan('ete:user:create')
            ->expectsQuestion('Nombre completo', 'ETE Administrator')
            ->expectsQuestion('Usuario', 'ETE.Admin')
            ->expectsQuestion('Correo electrónico', 'ADMIN@example.com')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'Secure-password-123')
            ->expectsQuestion('Confirma la contraseña', 'Secure-password-123')
            ->expectsConfirmation('¿Confirmaste que esta persona controla este email?', 'yes')
            ->expectsOutputToContain('Cuenta ETE creada para ete.admin con rol Administrador.')
            ->assertSuccessful();

        $user = User::query()->sole();

        $this->assertSame('ete.admin', $user->username);
        $this->assertSame('admin@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Secure-password-123', $user->password));
        $this->assertTrue($user->hasRole('administrator'));
    }

    public function test_user_password_can_be_reset_from_the_console_without_echoing_it(): void
    {
        $user = User::factory()->create();

        $this->artisan('ete:user:password-reset')
            ->expectsQuestion('Usuario o correo electrónico', $user->username)
            ->expectsQuestion('Nueva contraseña', 'Secure-new-password-456')
            ->expectsQuestion('Confirma la nueva contraseña', 'Secure-new-password-456')
            ->expectsOutputToContain('La contraseña fue actualizada correctamente.')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('Secure-new-password-456', $user->fresh()->password));
    }

    public function test_user_password_reset_fails_when_the_account_does_not_exist(): void
    {
        $this->artisan('ete:user:password-reset')
            ->expectsQuestion('Usuario o correo electrónico', 'missing.user')
            ->expectsOutputToContain('No se encontró una cuenta única con ese usuario o correo.')
            ->assertFailed();
    }
}
