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
}
