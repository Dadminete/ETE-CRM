<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Client;
use App\Models\ClientEquipment;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Service;
use App\Models\Subscription;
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

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_dashboard_summarizes_the_client_portfolio_and_related_records(): void
    {
        $administrator = $this->createAdministrator();
        $activeClient = Client::query()->create([
            'codigo_cliente' => 'CLI-DASH-ACTIVE',
            'nombre' => 'Ana',
            'apellidos' => 'Dashboard',
            'fecha_ingreso' => now(),
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-DASH-INACTIVE',
            'nombre' => 'Luis',
            'apellidos' => 'Anterior',
            'estado' => 'inactivo',
            'fecha_ingreso' => now()->subMonth(),
        ]);
        $category = Category::query()->create(['nombre' => 'Internet dashboard']);
        $service = Service::query()->create([
            'nombre' => 'Internet residencial',
            'categoria_id' => $category->id,
            'tipo' => 'internet',
        ]);
        $plan = Plan::query()->create([
            'nombre' => 'Plan dashboard',
            'categoria_id' => $category->id,
            'precio' => 1200,
            'subida_kbps' => 5120,
            'bajada_mbps' => 50,
        ]);
        $upcomingSubscription = Subscription::query()->create([
            'cliente_id' => $activeClient->id,
            'servicio_id' => $service->id,
            'plan_id' => $plan->id,
            'numero_contrato' => 'SUB-DASH-UPCOMING',
            'fecha_inicio' => now()->subMonth(),
            'fecha_proximo_pago' => today()->addDays(3),
            'precio_mensual' => 1200,
            'dia_facturacion' => 1,
            'estado' => 'activo',
        ]);
        Subscription::query()->create([
            'cliente_id' => $activeClient->id,
            'servicio_id' => $service->id,
            'plan_id' => $plan->id,
            'numero_contrato' => 'SUB-DASH-OVERDUE',
            'fecha_inicio' => now()->subMonths(2),
            'fecha_proximo_pago' => today()->subDays(2),
            'precio_mensual' => 1200,
            'dia_facturacion' => 1,
            'estado' => 'activo',
        ]);
        ClientEquipment::query()->create([
            'cliente_id' => $activeClient->id,
            'suscripcion_id' => $upcomingSubscription->id,
            'tipo' => 'Router',
            'estado' => 'activo',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/dashboard')
                ->where('metrics.totalClients', 2)
                ->where('metrics.activeClients', 1)
                ->where('metrics.inactiveClients', 1)
                ->where('metrics.newThisMonth', 1)
                ->where('services.activeSubscriptions', 2)
                ->where('services.clientsWithActiveSubscriptions', 1)
                ->where('services.equipmentCount', 1)
                ->where('services.overdueSubscriptions', 1)
                ->where('services.upcomingPayments.0.id', $upcomingSubscription->id)
                ->where('services.upcomingPayments.0.cliente', 'Ana Dashboard'));
    }

    public function test_subscription_listing_shows_contract_and_scheduled_payment_details(): void
    {
        $administrator = $this->createAdministrator();
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-SUB-LIST',
            'nombre' => 'Nora',
            'apellidos' => 'Suscripciones',
        ]);
        $category = Category::query()->create(['nombre' => 'Internet suscripciones']);
        $service = Service::query()->create([
            'nombre' => 'Internet empresarial',
            'categoria_id' => $category->id,
            'tipo' => 'internet',
        ]);
        $plan = Plan::query()->create([
            'nombre' => 'Plan empresarial',
            'categoria_id' => $category->id,
            'precio' => 1800,
            'subida_kbps' => 10000,
            'bajada_mbps' => 100,
        ]);
        Subscription::query()->create([
            'cliente_id' => $client->id,
            'servicio_id' => $service->id,
            'plan_id' => $plan->id,
            'numero_contrato' => 'SUB-LIST-001',
            'fecha_inicio' => today()->subMonth(),
            'fecha_proximo_pago' => today()->addDays(3),
            'precio_mensual' => 1800,
            'dia_facturacion' => 1,
            'estado' => 'activo',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.subscriptions.index', ['search' => 'empresarial']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/subscriptions')
                ->where('subscriptions.total', 1)
                ->where('subscriptions.data.0.cliente', 'Nora Suscripciones')
                ->where('subscriptions.data.0.numero_contrato', 'SUB-LIST-001')
                ->where('subscriptions.data.0.servicio', 'Internet empresarial')
                ->where('subscriptions.data.0.plan', 'Plan empresarial')
                ->where('metrics.total', 1)
                ->where('metrics.active', 1)
                ->where('metrics.upcoming', 1));
    }

    public function test_users_without_client_view_permission_cannot_view_the_client_dashboard(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->actingAs(User::factory()->create())
            ->get(route('clients.dashboard'))
            ->assertForbidden();
    }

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

    public function test_administrators_can_view_a_client_profile_with_billing_and_service_records(): void
    {
        $administrator = $this->createAdministrator();
        $referrer = Client::query()->create([
            'codigo_cliente' => 'CLI-REFERRER-PROFILE',
            'nombre' => 'Rosa',
            'apellidos' => 'Referidora',
        ]);
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-PROFILE',
            'cedula' => '001-0000000-9',
            'nombre' => 'Ana',
            'apellidos' => 'Perfil',
            'telefono' => '8095550100',
            'email' => 'ana@example.com',
            'referido_por' => $referrer->id,
            'limite_crediticio' => 5000,
            'credito_disponible' => 3500,
        ]);
        $category = Category::query()->create(['nombre' => 'Internet perfil']);
        $service = Service::query()->create([
            'nombre' => 'Internet residencial',
            'categoria_id' => $category->id,
            'tipo' => 'internet',
            'precio_base' => 1200,
        ]);
        $plan = Plan::query()->create([
            'nombre' => 'Plan 50 Mbps',
            'categoria_id' => $category->id,
            'precio' => 1200,
            'subida_kbps' => 5120,
            'bajada_mbps' => 50,
        ]);
        $subscription = Subscription::query()->create([
            'cliente_id' => $client->id,
            'servicio_id' => $service->id,
            'plan_id' => $plan->id,
            'numero_contrato' => 'SUB-PROFILE-001',
            'fecha_inicio' => '2026-12-01',
            'fecha_proximo_pago' => '2027-01-01',
            'precio_mensual' => 1200,
            'dia_facturacion' => 1,
            'estado' => 'activo',
        ]);
        ClientEquipment::query()->create([
            'cliente_id' => $client->id,
            'suscripcion_id' => $subscription->id,
            'tipo' => 'Router',
            'marca' => 'Marca',
            'modelo' => 'Modelo',
            'numero_serie' => 'SN-001',
            'estado' => 'activo',
        ]);
        $invoiceId = (string) Str::uuid();
        DB::table('facturas_clientes')->insert([
            'id' => $invoiceId,
            'numero_factura' => 'FAC-PROFILE-001',
            'cliente_id' => $client->id,
            'tipo_factura' => 'servicio',
            'fecha_factura' => '2026-12-01',
            'fecha_vencimiento' => '2027-01-01',
            'subtotal' => 1200,
            'descuento' => 0,
            'itbis' => 0,
            'total' => 1200,
            'estado' => 'pendiente',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('detalle_facturas')->insert([
            'id' => (string) Str::uuid(),
            'factura_id' => $invoiceId,
            'concepto' => 'Internet mensual',
            'cantidad' => 1,
            'precio_unitario' => 1200,
            'subtotal' => 1200,
            'descuento' => 0,
            'impuesto' => 0,
            'total' => 1200,
            'orden' => 1,
        ]);
        DB::table('pagos_clientes')->insert([
            'id' => (string) Str::uuid(),
            'factura_id' => $invoiceId,
            'cliente_id' => $client->id,
            'numero_pago' => 'PAG-PROFILE-001',
            'fecha_pago' => '2026-12-02',
            'monto' => 500,
            'descuento' => 0,
            'moneda' => 'DOP',
            'metodo_pago' => 'efectivo',
            'estado' => 'confirmado',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('cuentas_por_cobrar')->insert([
            'id' => (string) Str::uuid(),
            'factura_id' => $invoiceId,
            'cliente_id' => $client->id,
            'numero_documento' => 'CXC-PROFILE-001',
            'fecha_emision' => '2026-12-01',
            'fecha_vencimiento' => '2027-01-01',
            'monto_original' => 1200,
            'monto_pendiente' => 700,
            'moneda' => 'DOP',
            'estado' => 'pendiente',
            'dias_vencido' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.show', $client))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/show')
                ->where('client.codigo_cliente', 'CLI-PROFILE')
                ->where('client.referrer.codigo_cliente', 'CLI-REFERRER-PROFILE')
                ->where('subscriptions.0.plan', 'Plan 50 Mbps')
                ->where('subscriptions.0.velocidad_bajada_mbps', 50)
                ->where('equipments.0.numero_serie', 'SN-001')
                ->where('invoices.0.numero_factura', 'FAC-PROFILE-001')
                ->where('invoices.0.detalles.0.concepto', 'Internet mensual')
                ->where('payments.0.numero_pago', 'PAG-PROFILE-001')
                ->where('receivables.0.monto_pendiente', '700.00')
                ->where('access.services', true)
                ->where('access.invoices', true)
                ->where('access.payments', true));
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
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('inertia.flash_data.toast.message', function (string $message): bool {
                return str_contains($message, 'Código asignado: CLI-');
            });

        $client = Client::query()->where('cedula', '001-0000000-1')->firstOrFail();

        $this->assertSame('maria@example.com', $client->email);
        $this->assertStringStartsWith('CLI-', $client->codigo_cliente);
        $this->assertStringStartsWith('clients/', $client->foto_path);
        Http::assertSent(fn (ClientRequest $request): bool => str_contains(
            $request->url(),
            '/storage/v1/object/ete-crm-private/clients/',
        ) && $request->hasHeader('apikey', 'test-storage-secret'));
    }

    public function test_administrators_can_create_a_client_with_all_profile_fields_and_multiple_subscriptions(): void
    {
        $administrator = $this->createAdministrator();
        $referral = Client::query()->create([
            'codigo_cliente' => 'CLI-REFERRAL',
            'nombre' => 'Rosa',
            'apellidos' => 'Referidora',
        ]);
        $category = Category::query()->create(['nombre' => 'Internet']);
        $service = Service::query()->create([
            'nombre' => 'Internet residencial',
            'categoria_id' => $category->id,
            'tipo' => 'internet',
            'precio_base' => 1200,
            'moneda' => 'DOP',
        ]);
        $plan = Plan::query()->create([
            'nombre' => 'Plan 50 Mbps',
            'categoria_id' => $category->id,
            'precio' => 1200,
            'subida_kbps' => 5120,
            'bajada_mbps' => 50,
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/create')
                ->where('canManageServices', true)
                ->has('services', 1)
                ->has('plans', 1)
                ->has('referralClients', 1));

        $this->actingAs($administrator)
            ->post(route('clients.store'), [
                'nombre' => 'María',
                'apellidos' => 'García',
                'cedula' => '001-0000000-2',
                'telefono' => '8095550100',
                'telefono_secundario' => '8095550101',
                'email' => 'MARIA@example.com',
                'direccion' => 'Calle Principal 123',
                'sector_barrio' => 'Centro',
                'ciudad' => 'Santo Domingo',
                'provincia' => 'Distrito Nacional',
                'codigo_postal' => '10101',
                'coordenadas_lat' => '18.4861',
                'coordenadas_lng' => '-69.9312',
                'fecha_suscripcion' => '2026-12-01',
                'sexo' => 'F',
                'contacto' => 'María García',
                'contacto_emergencia' => 'Juan García',
                'telefono_emergencia' => '8095550102',
                'referencia_direccion' => 'Frente al parque',
                'tipo_cliente' => 'residencial',
                'categoria_cliente' => 'NUEVO',
                'estado' => 'activo',
                'limite_crediticio' => '5000',
                'credito_disponible' => '4500',
                'dias_credito' => '30',
                'descuento_porcentaje' => '5',
                'notas' => 'Cliente de prueba',
                'referido_por' => $referral->id,
                'fecha_ingreso' => '2026-12-01',
                'subscriptions' => [
                    [
                        'servicio_id' => $service->id,
                        'plan_id' => $plan->id,
                        'fecha_inicio' => '2026-12-01',
                        'fecha_proximo_pago' => '2027-01-01',
                        'precio_mensual' => '1200',
                        'dia_facturacion' => '1',
                        'notas_servicio' => 'Instalación inicial',
                    ],
                    [
                        'servicio_id' => $service->id,
                        'plan_id' => '',
                        'fecha_inicio' => '2026-12-02',
                        'fecha_proximo_pago' => '',
                        'precio_mensual' => '500',
                        'dia_facturacion' => '5',
                        'notas_servicio' => '',
                    ],
                ],
            ])
            ->assertRedirect(route('clients.index'));

        $client = Client::query()->where('cedula', '001-0000000-2')->firstOrFail();

        $this->assertSame('maria@example.com', $client->email);
        $this->assertSame('8095550101', $client->telefono_secundario);
        $this->assertSame('Calle Principal 123', $client->direccion);
        $this->assertSame('F', $client->sexo);
        $this->assertSame($referral->id, $client->referido_por);
        $this->assertDatabaseCount('suscripciones', 2);
        $this->assertDatabaseHas('suscripciones', [
            'cliente_id' => $client->id,
            'servicio_id' => $service->id,
            'plan_id' => $plan->id,
            'precio_mensual' => 1200,
        ]);
        $this->assertDatabaseHas('suscripciones', [
            'cliente_id' => $client->id,
            'servicio_id' => $service->id,
            'plan_id' => null,
            'precio_mensual' => 500,
        ]);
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
    }

    public function test_client_listings_normalize_blank_and_padded_statuses(): void
    {
        $administrator = $this->createAdministrator();
        $blankStatusClient = Client::query()->create([
            'codigo_cliente' => 'CLI-BLANK-STATUS',
            'nombre' => 'Elena',
            'apellidos' => 'Sin Estado',
            'estado' => '   ',
        ]);
        Client::query()->create([
            'codigo_cliente' => 'CLI-PADDED-ACTIVE',
            'nombre' => 'Gabriela',
            'apellidos' => 'Activa',
            'estado' => ' ACTIVO ',
        ]);
        $paddedInactiveClient = Client::query()->create([
            'codigo_cliente' => 'CLI-PADDED-INACTIVE',
            'nombre' => 'Inés',
            'apellidos' => 'Inactiva',
            'estado' => ' Inactivo ',
        ]);

        $this->actingAs($administrator)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('clients.total', 2)
                ->where('clients.data.0.codigo_cliente', $blankStatusClient->codigo_cliente)
                ->where('clients.data.0.estado', 'activo')
                ->where('clients.data.1.codigo_cliente', 'CLI-PADDED-ACTIVE'));

        $this->get(route('clients.inactive'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('clients.total', 1)
                ->where('clients.data.0.codigo_cliente', $paddedInactiveClient->codigo_cliente)
                ->where('clients.data.0.estado', 'Inactivo'));

        $this->get(route('clients.inactive', ['estado' => 'all_non_active']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('clients.total', 1));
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
            ->assertSessionHasErrors('motivo');

        $this->patch(route('clients.status.update', $client), [
            'estado' => 'inactivo',
            'motivo' => 'corto',
        ])->assertSessionHasErrors('motivo');

        $this->patch(route('clients.status.update', $client), [
            'estado' => 'inactivo',
            'motivo' => 'Cliente solicitó suspender el servicio.',
        ])
            ->assertRedirect(route('clients.index'));

        $this->assertSame('inactivo', $client->fresh()->estado);
        $this->assertSame(
            'Cliente solicitó suspender el servicio.',
            $client->fresh()->motivo_estado,
        );

        $this->patch(route('clients.status.update', $client), ['estado' => 'activo'])
            ->assertRedirect(route('clients.index'));

        $this->assertSame('activo', $client->fresh()->estado);
        $this->assertSame(
            'Cliente solicitó suspender el servicio.',
            $client->fresh()->motivo_estado,
        );
    }

    public function test_creating_an_inactive_client_requires_and_saves_a_reason(): void
    {
        $administrator = $this->createAdministrator();

        $this->actingAs($administrator)
            ->post(route('clients.store'), [
                'nombre' => 'Inés',
                'apellidos' => 'Temporal',
                'estado' => 'inactivo',
            ])
            ->assertSessionHasErrors('motivo_estado');

        $this->post(route('clients.store'), [
            'nombre' => 'Inés',
            'apellidos' => 'Temporal',
            'estado' => 'inactivo',
            'motivo_estado' => 'corto',
        ])->assertSessionHasErrors('motivo_estado');

        $this->post(route('clients.store'), [
            'nombre' => 'Inés',
            'apellidos' => 'Temporal',
            'estado' => 'inactivo',
            'motivo_estado' => 'Registro importado como inactivo.',
        ])->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clientes', [
            'nombre' => 'Inés',
            'estado' => 'inactivo',
            'motivo_estado' => 'Registro importado como inactivo.',
        ]);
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
            ->get(route('clients.create'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'nombre' => 'María',
                'apellidos' => 'García',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_users_without_client_view_permission_cannot_view_a_client_profile(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $client = Client::query()->create([
            'codigo_cliente' => 'CLI-PROFILE-LOCKED',
            'nombre' => 'Ana',
            'apellidos' => 'Privada',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('clients.show', $client))
            ->assertForbidden();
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
