<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientEquipment;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\TestImage;
use Tests\TestCase;

class ClientEquipmentServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_directory_shows_service_and_equipment_counts(): void
    {
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-DIRECTORY');
        $catalog = $this->createCatalog();
        $subscriptionId = (string) Str::uuid();

        DB::table('suscripciones')->insert([
            'id' => $subscriptionId,
            'cliente_id' => $client->id,
            'servicio_id' => $catalog['service_id'],
            'plan_id' => $catalog['plan_id'],
            'numero_contrato' => 'TEST-SUB-DIRECTORY',
            'fecha_inicio' => '2026-01-01',
            'estado' => 'activo',
            'precio_mensual' => 1500,
            'dia_facturacion' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('equipos_clientes')->insert([
            'id' => (string) Str::uuid(),
            'cliente_id' => $client->id,
            'suscripcion_id' => $subscriptionId,
            'tipo' => 'Router',
            'estado' => 'activo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.equipment-services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/equipment-services/index')
                ->where('clients.total', 1)
                ->where('clients.data.0.codigo_cliente', $client->codigo_cliente)
                ->where('clients.data.0.subscriptions_count', 1)
                ->where('clients.data.0.active_subscriptions_count', 1)
                ->where('clients.data.0.equipments_count', 1));
    }

    public function test_client_directory_only_lists_active_clients(): void
    {
        $administrator = $this->createAdministrator();
        $activeClient = $this->createClient('CLI-EQUIPMENT-ACTIVE');
        $activeClient->update(['nombre' => 'Ana']);
        $uppercaseActiveClient = $this->createClient('CLI-EQUIPMENT-ACTIVE-UPPER');
        $uppercaseActiveClient->update([
            'nombre' => 'Beatriz',
            'estado' => 'ACTIVO',
        ]);
        $inactiveClient = $this->createClient('CLI-EQUIPMENT-INACTIVE');
        $inactiveClient->update([
            'nombre' => 'Carlos',
            'estado' => 'inactivo',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.equipment-services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('clients.total', 2)
                ->where('clients.data.0.codigo_cliente', $activeClient->codigo_cliente)
                ->where('clients.data.1.codigo_cliente', $uppercaseActiveClient->codigo_cliente));
    }

    public function test_client_detail_lists_services_plans_and_equipment(): void
    {
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-DETAIL');
        DB::table('clientes')->where('id', $client->id)->update([
            'direccion' => 'Calle de prueba 123',
            'sexo' => 'F',
        ]);
        $catalog = $this->createCatalog();
        $subscriptionId = (string) Str::uuid();

        DB::table('suscripciones')->insert([
            'id' => $subscriptionId,
            'cliente_id' => $client->id,
            'servicio_id' => $catalog['service_id'],
            'plan_id' => $catalog['plan_id'],
            'numero_contrato' => 'TEST-SUB-DETAIL',
            'fecha_inicio' => '2026-01-01',
            'estado' => 'activo',
            'precio_mensual' => 1500,
            'dia_facturacion' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('equipos_clientes')->insert([
            'id' => (string) Str::uuid(),
            'cliente_id' => $client->id,
            'suscripcion_id' => $subscriptionId,
            'tipo' => 'ONT',
            'marca' => 'TestBrand',
            'modelo' => 'TestModel',
            'estado' => 'activo',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.equipment-services.show', $client))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/equipment-services/show')
                ->where('client.codigo_cliente', $client->codigo_cliente)
                ->where('client.direccion', 'Calle de prueba 123')
                ->where('client.sexo', 'F')
                ->where('subscriptions.0.numero_contrato', 'TEST-SUB-DETAIL')
                ->where('subscriptions.0.servicio', 'Internet Residencial')
                ->where('subscriptions.0.plan', 'Fibra 100')
                ->where('equipments.0.tipo', 'ONT')
                ->where('equipments.0.contrato', 'TEST-SUB-DETAIL')
                ->where('services.0.nombre', 'Internet Residencial')
                ->where('plans.0.nombre', 'Fibra 100')
                ->where('canManage', true));
    }

    public function test_client_detail_signs_private_client_and_equipment_photos(): void
    {
        config([
            'services.supabase.url' => 'https://project-ref.supabase.co',
            'services.supabase.service_role_key' => 'test-storage-secret',
            'services.supabase.storage_bucket' => 'ete-crm-private',
        ]);
        Http::fake([
            '*' => Http::response([
                'signedURL' => '/object/sign/ete-crm-private/photo.jpg?token=short-lived',
            ], 200),
        ]);
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-PHOTOS');
        $client->update(['foto_path' => 'clients/private.jpg']);
        ClientEquipment::query()->create([
            'cliente_id' => $client->id,
            'tipo' => 'Router',
            'estado' => 'activo',
            'foto_wifi_path' => 'equipment/wifi/private.jpg',
            'foto_cpe_path' => 'equipment/cpe/private.jpg',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.equipment-services.show', $client))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where(
                    'client.photo_url',
                    'https://project-ref.supabase.co/storage/v1/object/sign/ete-crm-private/photo.jpg?token=short-lived',
                )
                ->where(
                    'equipments.0.wifi_photo_url',
                    'https://project-ref.supabase.co/storage/v1/object/sign/ete-crm-private/photo.jpg?token=short-lived',
                )
                ->where(
                    'equipments.0.cpe_photo_url',
                    'https://project-ref.supabase.co/storage/v1/object/sign/ete-crm-private/photo.jpg?token=short-lived',
                ));

        Http::assertSentCount(3);
    }

    public function test_managers_can_register_a_subscription_and_related_equipment(): void
    {
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-CREATE');
        $catalog = $this->createCatalog();

        $this->actingAs($administrator)
            ->post(route('clients.subscriptions.store', $client), [
                'servicio_id' => $catalog['service_id'],
                'plan_id' => $catalog['plan_id'],
                'fecha_inicio' => '2026-12-01',
                'fecha_proximo_pago' => '2027-01-01',
                'precio_mensual' => '1500.00',
                'dia_facturacion' => '1',
                'notas_servicio' => 'Instalación inicial',
            ])
            ->assertRedirect(route('clients.equipment-services.show', $client));

        $subscription = DB::table('suscripciones')
            ->where('cliente_id', $client->id)
            ->first();

        $this->assertNotNull($subscription);
        $this->assertSame('activo', $subscription->estado);
        $this->assertStringStartsWith('SUB-2026-', $subscription->numero_contrato);

        $this->post(route('clients.equipment.store', $client), [
            'suscripcion_id' => $subscription->id,
            'tipo' => 'Router',
            'marca' => 'TestBrand',
            'modelo' => 'TestModel',
            'numero_serie' => 'SERIAL-123',
            'mac_address' => 'aa:bb:cc:dd:ee:ff',
            'fecha_instalacion' => '2026-12-01',
            'notas' => 'Instalado en sala',
        ])
            ->assertRedirect(route('clients.equipment-services.show', $client));

        $equipment = DB::table('equipos_clientes')
            ->where('cliente_id', $client->id)
            ->first();

        $this->assertNotNull($equipment);
        $this->assertSame($subscription->id, $equipment->suscripcion_id);
        $this->assertSame('AA:BB:CC:DD:EE:FF', $equipment->mac_address);
        $this->assertSame('activo', $equipment->estado);
    }

    public function test_managers_can_register_equipment_with_wifi_and_cpe_photos(): void
    {
        config([
            'services.supabase.url' => 'https://project-ref.supabase.co',
            'services.supabase.service_role_key' => 'test-storage-secret',
            'services.supabase.storage_bucket' => 'ete-crm-private',
        ]);
        Http::fake(['*' => Http::response([], 200)]);
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-WITH-PHOTOS');

        $this->actingAs($administrator)
            ->post(route('clients.equipment.store', $client), [
                'tipo' => 'Router',
                'wifi_photo' => TestImage::png('wifi.png'),
                'cpe_photo' => TestImage::png('cpe.png'),
            ])
            ->assertRedirect(route('clients.equipment-services.show', $client));

        $equipment = ClientEquipment::query()->where('cliente_id', $client->id)->firstOrFail();

        $this->assertStringStartsWith('equipment/wifi/', $equipment->foto_wifi_path);
        $this->assertStringStartsWith('equipment/cpe/', $equipment->foto_cpe_path);
        Http::assertSent(fn (ClientRequest $request): bool => str_contains(
            $request->url(),
            '/storage/v1/object/ete-crm-private/equipment/wifi/',
        ));
        Http::assertSent(fn (ClientRequest $request): bool => str_contains(
            $request->url(),
            '/storage/v1/object/ete-crm-private/equipment/cpe/',
        ));
    }

    public function test_managers_can_replace_equipment_photos_without_deleting_unreplaced_photos(): void
    {
        config([
            'services.supabase.url' => 'https://project-ref.supabase.co',
            'services.supabase.service_role_key' => 'test-storage-secret',
            'services.supabase.storage_bucket' => 'ete-crm-private',
        ]);
        Http::fake(['*' => Http::response([], 200)]);
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-PHOTO-REPLACE');
        $equipment = ClientEquipment::query()->create([
            'cliente_id' => $client->id,
            'tipo' => 'Router',
            'estado' => 'activo',
            'foto_wifi_path' => 'equipment/wifi/old.png',
            'foto_cpe_path' => 'equipment/cpe/keep.png',
        ]);

        $this->actingAs($administrator)
            ->post(route('clients.equipment.photos.update', [$client, $equipment]), [
                'wifi_photo' => TestImage::png('replacement.png'),
            ])
            ->assertRedirect(route('clients.equipment-services.show', $client));

        $equipment->refresh();
        $this->assertNotSame('equipment/wifi/old.png', $equipment->foto_wifi_path);
        $this->assertSame('equipment/cpe/keep.png', $equipment->foto_cpe_path);
        Http::assertSent(fn (ClientRequest $request): bool => $request->method() === 'DELETE'
            && str_contains($request->url(), '/storage/v1/object/ete-crm-private'));
    }

    public function test_managers_cannot_replace_photos_on_another_clients_equipment(): void
    {
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-PHOTO-OWNER');
        $otherClient = $this->createClient('CLI-EQUIPMENT-PHOTO-OTHER');
        $equipment = ClientEquipment::query()->create([
            'cliente_id' => $otherClient->id,
            'tipo' => 'Router',
            'estado' => 'activo',
        ]);

        $this->actingAs($administrator)
            ->post(route('clients.equipment.photos.update', [$client, $equipment]), [
                'wifi_photo' => TestImage::png('unauthorized.png'),
            ])
            ->assertForbidden();

        $this->assertNull($equipment->fresh()->foto_wifi_path);
    }

    public function test_equipment_cannot_be_linked_to_another_clients_subscription(): void
    {
        $administrator = $this->createAdministrator();
        $client = $this->createClient('CLI-EQUIPMENT-OWNER');
        $otherClient = $this->createClient('CLI-EQUIPMENT-OTHER');
        $subscriptionId = (string) Str::uuid();

        DB::table('suscripciones')->insert([
            'id' => $subscriptionId,
            'cliente_id' => $otherClient->id,
            'numero_contrato' => 'TEST-SUB-OTHER',
            'fecha_inicio' => '2026-01-01',
            'estado' => 'activo',
            'precio_mensual' => 1500,
            'dia_facturacion' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->postJson(route('clients.equipment.store', $client), [
                'suscripcion_id' => $subscriptionId,
                'tipo' => 'Router',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('suscripcion_id');

        $this->assertDatabaseCount('equipos_clientes', 0);
    }

    public function test_service_and_equipment_management_requires_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $client = $this->createClient('CLI-EQUIPMENT-LOCKED');

        $this->actingAs($user)
            ->get(route('clients.equipment-services.index'))
            ->assertForbidden();

        $this->post(route('clients.equipment.store', $client), [
            'tipo' => 'Router',
        ])->assertForbidden();

        $this->assertDatabaseCount('equipos_clientes', 0);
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

    private function createClient(string $code): Client
    {
        return Client::query()->create([
            'codigo_cliente' => $code,
            'nombre' => 'Cliente',
            'apellidos' => 'Prueba',
        ]);
    }

    /**
     * @return array{service_id: string, plan_id: int}
     */
    private function createCatalog(): array
    {
        $categoryId = (string) Str::uuid();
        $serviceId = (string) Str::uuid();

        DB::table('categorias')->insert([
            'id' => $categoryId,
            'nombre' => 'Internet',
            'activo' => true,
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('servicios')->insert([
            'id' => $serviceId,
            'nombre' => 'Internet Residencial',
            'descripcion' => 'Acceso de fibra',
            'descripcion_corta' => 'Fibra',
            'categoria_id' => $categoryId,
            'tipo' => 'internet',
            'es_recurrente' => true,
            'requiere_plan' => true,
            'precio_base' => 1500,
            'moneda' => 'DOP',
            'activo' => true,
            'destacado' => false,
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $planId = DB::table('planes')->insertGetId([
            'nombre' => 'Fibra 100',
            'descripcion' => 'Plan de 100 Mbps',
            'categoria_id' => $categoryId,
            'precio' => 1500,
            'moneda' => 'DOP',
            'subida_kbps' => 50000,
            'bajada_mbps' => 100,
            'activo' => true,
            'orden' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['service_id' => $serviceId, 'plan_id' => $planId];
    }
}
