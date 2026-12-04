<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\TestImage;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_clients_page_preserves_existing_photo_urls_and_signs_private_photos(): void
    {
        $administrator = $this->createAdministrator();
        $legacyClient = Client::query()->create([
            'codigo_cliente' => 'CLI-LEGACY',
            'nombre' => 'Ana',
            'apellidos' => 'Legacy',
        ]);
        $legacyClient->foto_url = 'https://legacy.example.test/client.jpg';
        $legacyClient->save();
        $privateClient = Client::query()->create([
            'codigo_cliente' => 'CLI-PRIVATE',
            'nombre' => 'Zoe',
            'apellidos' => 'Private',
            'foto_path' => 'clients/private.jpg',
        ]);
        config([
            'services.supabase.url' => 'https://project-ref.supabase.co',
            'services.supabase.service_role_key' => 'test-storage-secret',
            'services.supabase.storage_bucket' => 'ete-crm-private',
        ]);
        Http::fake([
            '*storage/v1/object/sign/ete-crm-private/clients/private.jpg' => Http::response([
                'signedURL' => '/object/sign/ete-crm-private/clients/private.jpg?token=short-lived',
            ], 200),
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/index')
                ->where('clients.data.0.photo_url', 'https://legacy.example.test/client.jpg')
                ->where(
                    'clients.data.1.photo_url',
                    'https://project-ref.supabase.co/storage/v1/object/sign/ete-crm-private/clients/private.jpg?token=short-lived',
                ));

        $this->assertNotNull($legacyClient->fresh());
        $this->assertNotNull($privateClient->fresh());
    }

    public function test_clients_page_displays_small_legacy_embedded_image_data(): void
    {
        $administrator = $this->createAdministrator();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-EMBEDDED',
            'nombre' => 'Ana',
            'apellidos' => 'Embedded',
        ]);
        $client->foto_url = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC';
        $client->save();

        $this->actingAs($administrator)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'clients.data.0.photo_url',
                    $client->foto_url,
                ));
    }

    public function test_clients_page_omits_unsupported_legacy_data_uris(): void
    {
        $administrator = $this->createAdministrator();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-UNSAFE-URI',
            'nombre' => 'Ana',
            'apellidos' => 'Unsafe',
        ]);
        $client->foto_url = 'data:text/html;base64,PHNjcmlwdD4=';
        $client->save();

        $this->actingAs($administrator)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('clients.data.0.photo_url', null));
    }

    public function test_administrators_can_create_a_client_with_a_private_photo(): void
    {
        config([
            'services.supabase.url' => 'https://project-ref.supabase.co',
            'services.supabase.service_role_key' => 'test-storage-secret',
            'services.supabase.storage_bucket' => 'ete-crm-private',
        ]);
        Http::fake(['*' => Http::response([], 200)]);
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator)
            ->post(route('clients.store'), [
                'nombre' => 'María',
                'apellidos' => 'García',
                'cedula' => '001-0000000-1',
                'telefono' => '8095550100',
                'email' => 'MARIA@example.com',
                'photo' => TestImage::png('client.png'),
            ])
            ->assertRedirect(route('clients.index'));

        $client = Client::query()->where('cedula', '001-0000000-1')->firstOrFail();

        $this->assertSame('maria@example.com', $client->email);
        $this->assertStringStartsWith('CLI-', $client->codigo_cliente);
        $this->assertStringStartsWith('clients/', $client->foto_path);
        Http::assertSent(fn (ClientRequest $request): bool => str_contains(
            $request->url(),
            '/storage/v1/object/ete-crm-private/clients/',
        ) && $request->hasHeader('apikey', 'test-storage-secret'));
    }

    public function test_clients_can_be_searched_and_sorted_with_requested_page_size(): void
    {
        $administrator = $this->createAdministrator();
        Client::query()->create([
            'codigo_cliente' => 'CLI-ZOE',
            'nombre' => 'Zoe',
            'apellidos' => 'Zulu',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-ANA',
            'nombre' => 'Ana',
            'apellidos' => 'Alpha',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-ANNA',
            'nombre' => 'Anna',
            'apellidos' => 'Beta',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.index', [
                'search' => 'an',
                'sort' => 'nombre',
                'direction' => 'desc',
                'per_page' => 10,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', 'an')
                ->where('filters.sort', 'nombre')
                ->where('filters.direction', 'desc')
                ->where('filters.per_page', 10)
                ->where('clients.total', 2)
                ->where('clients.data.0.nombre', 'Anna')
                ->where('clients.data.1.nombre', 'Ana'));
    }

    public function test_clients_are_sorted_by_name_from_a_to_z_by_default(): void
    {
        $administrator = $this->createAdministrator();
        Client::query()->create([
            'codigo_cliente' => 'CLI-ANA-Z',
            'nombre' => 'Ana',
            'apellidos' => 'Zulu',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-BEA',
            'nombre' => 'Beatriz',
            'apellidos' => 'Alfa',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-ANA-A',
            'nombre' => 'Ana',
            'apellidos' => 'Alfa',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'nombre')
                ->where('filters.direction', 'asc')
                ->where('clients.data.0.codigo_cliente', 'CLI-ANA-A')
                ->where('clients.data.1.codigo_cliente', 'CLI-ANA-Z')
                ->where('clients.data.2.codigo_cliente', 'CLI-BEA'));
    }

    public function test_clients_page_shows_only_active_clients_by_default_and_filters_other_states(): void
    {
        $administrator = $this->createAdministrator();
        $activeClient = Client::query()->create([
            'codigo_cliente' => 'CLI-ACTIVE',
            'nombre' => 'Ana',
            'apellidos' => 'Activa',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-ACTIVE-UPPER',
            'nombre' => 'Beatriz',
            'apellidos' => 'Activa',
            'estado' => 'ACTIVO',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-INACTIVE',
            'nombre' => 'Carla',
            'apellidos' => 'Inactiva',
            'estado' => 'inactivo',
        ]);
        $suspendedClient = Client::query()->create([
            'codigo_cliente' => 'CLI-SUSPENDED',
            'nombre' => 'Diana',
            'apellidos' => 'Suspendida',
            'estado' => 'Suspendido',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.estado', 'activo')
                ->where('clients.total', 2)
                ->where('clients.data.0.codigo_cliente', $activeClient->codigo_cliente)
                ->where('statuses.0', 'activo')
                ->where('statuses.1', 'inactivo')
                ->where('statuses.2', 'Suspendido'));

        $this->get(route('clients.index', ['estado' => 'Suspendido']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.estado', 'Suspendido')
                ->where('clients.total', 1)
                ->where('clients.data.0.codigo_cliente', $suspendedClient->codigo_cliente));

        $this->get(route('clients.index', ['estado' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.estado', 'all')
                ->where('clients.total', 4));
    }

    public function test_inactive_client_listing_excludes_all_active_variants_and_filters_other_states(): void
    {
        $administrator = $this->createAdministrator();
        Client::query()->create([
            'codigo_cliente' => 'CLI-ACTIVE-LOWER',
            'nombre' => 'Ana',
            'apellidos' => 'Activa',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-ACTIVE-UPPER',
            'nombre' => 'Beatriz',
            'apellidos' => 'Activa',
            'estado' => 'ACTIVO',
        ]);
        $inactiveClient = Client::query()->create([
            'codigo_cliente' => 'CLI-INACTIVE-LIST',
            'nombre' => 'Carla',
            'apellidos' => 'Inactiva',
            'estado' => 'inactivo',
        ]);
        $suspendedClient = Client::query()->create([
            'codigo_cliente' => 'CLI-SUSPENDED-LIST',
            'nombre' => 'Diana',
            'apellidos' => 'Suspendida',
            'estado' => 'Suspendido',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.inactive'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('listingScope', 'inactive')
                ->where('filters.estado', 'all_non_active')
                ->where('clients.total', 2)
                ->where('statuses.0', 'inactivo')
                ->where('statuses.1', 'Suspendido')
                ->where('clients.data.0.codigo_cliente', $inactiveClient->codigo_cliente)
                ->where('clients.data.1.codigo_cliente', $suspendedClient->codigo_cliente));

        $this->get(route('clients.inactive', ['estado' => 'inactivo']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.estado', 'inactivo')
                ->where('clients.total', 1)
                ->where('clients.data.0.codigo_cliente', $inactiveClient->codigo_cliente));

        $this->get(route('clients.inactive', ['estado' => 'all_non_active']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('clients.total', 2));
    }

    public function test_inactive_listing_rejects_active_status_filter_and_status_changes_return_to_it(): void
    {
        $administrator = $this->createAdministrator();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-INACTIVE-RETURN',
            'nombre' => 'Elena',
            'apellidos' => 'Cliente',
            'estado' => 'inactivo',
        ]);

        $this->actingAs($administrator)
            ->getJson(route('clients.inactive', ['estado' => 'activo']))
            ->assertUnprocessable();

        $this->patch(route('clients.status.update', $client).'?listing=inactive', ['estado' => 'activo'])
            ->assertRedirect(route('clients.inactive'));
    }

    public function test_administrators_can_mark_a_client_inactive_and_reactivate_it(): void
    {
        $administrator = $this->createAdministrator();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-STATUS',
            'nombre' => 'Ana',
            'apellidos' => 'Cliente',
        ]);

        $this->actingAs($administrator)
            ->patch(route('clients.status.update', $client), ['estado' => 'inactivo'])
            ->assertRedirect(route('clients.index'));

        $this->assertSame('inactivo', $client->fresh()->estado);

        $this->patch(route('clients.status.update', $client), ['estado' => 'activo'])
            ->assertRedirect(route('clients.index'));

        $this->assertSame('activo', $client->fresh()->estado);
    }

    public function test_administrators_can_update_a_client_and_replace_its_private_photo(): void
    {
        config([
            'services.supabase.url' => 'https://project-ref.supabase.co',
            'services.supabase.service_role_key' => 'test-storage-secret',
            'services.supabase.storage_bucket' => 'ete-crm-private',
        ]);
        Http::fake(['*' => Http::response([], 200)]);
        $administrator = $this->createAdministrator();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-EDIT',
            'cedula' => '001-0000000-1',
            'nombre' => 'Maria',
            'apellidos' => 'Viejo',
            'foto_path' => 'clients/old-photo.jpg',
        ]);

        $this->actingAs($administrator)
            ->patch(route('clients.update', $client), [
                'nombre' => 'María',
                'apellidos' => 'Nuevo',
                'cedula' => '001-0000000-1',
                'telefono' => '8095550100',
                'email' => 'MARIA@example.com',
                'photo' => TestImage::png('client.png'),
            ])
            ->assertRedirect(route('clients.index'));

        $client->refresh();

        $this->assertSame('María', $client->nombre);
        $this->assertSame('Nuevo', $client->apellidos);
        $this->assertSame('maria@example.com', $client->email);
        $this->assertNotSame('clients/old-photo.jpg', $client->foto_path);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'DELETE'
            && str_contains($request->url(), '/storage/v1/object/ete-crm-private'));
    }

    public function test_users_without_client_management_permission_cannot_create_clients(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'nombre' => 'María',
                'apellidos' => 'García',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_users_without_client_management_permission_cannot_update_clients(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-LOCKED',
            'nombre' => 'Ana',
            'apellidos' => 'Cliente',
        ]);

        $this->actingAs($user)
            ->patch(route('clients.update', $client), [
                'nombre' => 'Intento',
                'apellidos' => 'No autorizado',
            ])
            ->assertForbidden();

        $this->assertSame('Ana', $client->fresh()->nombre);
    }

    public function test_users_without_client_management_permission_cannot_change_client_status(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-STATUS-LOCKED',
            'nombre' => 'Ana',
            'apellidos' => 'Cliente',
        ]);

        $this->actingAs($user)
            ->patch(route('clients.status.update', $client), ['estado' => 'inactivo'])
            ->assertForbidden();

        $this->assertSame('activo', $client->fresh()->estado);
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
