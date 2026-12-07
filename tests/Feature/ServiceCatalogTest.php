<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_managers_can_view_the_three_catalog_forms(): void
    {
        $administrator = $this->createUserWithRole('administrator');

        $this->actingAs($administrator)
            ->get(route('services.categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('services/categories/index')
                ->where('canManage', true));

        $this->actingAs($administrator)
            ->get(route('services.plans.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('services/plans/index')
                ->where('canManage', true));

        $this->actingAs($administrator)
            ->get(route('services.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('services/catalog/index')
                ->where('canManage', true));
    }

    public function test_category_service_and_plan_records_can_be_created_updated_and_deactivated(): void
    {
        $administrator = $this->createUserWithRole('administrator');
        $this->actingAs($administrator);

        $this->post(route('services.categories.store'), [
            'nombre' => 'Internet',
            'descripcion' => 'Servicios de conectividad',
            'icono' => 'wifi',
            'color' => '#2563eb',
            'activo' => true,
            'orden' => 1,
        ])->assertRedirect(route('services.categories.index'));

        $category = Category::query()->where('nombre', 'Internet')->firstOrFail();

        $this->patch(route('services.categories.update', $category), [
            'nombre' => 'Internet residencial',
            'descripcion' => 'Planes de conectividad residencial',
            'icono' => 'wifi',
            'color' => '#2563eb',
            'activo' => true,
            'orden' => 2,
        ])->assertRedirect(route('services.categories.index'));

        $this->post(route('services.store'), [
            'nombre' => 'Internet residencial',
            'descripcion' => 'Conexión de fibra óptica',
            'descripcion_corta' => 'Internet por fibra',
            'categoria_id' => $category->id,
            'tipo' => 'internet',
            'es_recurrente' => true,
            'requiere_plan' => true,
            'precio_base' => '1500.00',
            'moneda' => 'DOP',
            'unidad_tiempo' => 'mes',
            'imagen' => 'https://example.test/internet.jpg',
            'caracteristicas' => ['Fibra óptica', 'Soporte técnico'],
            'activo' => true,
            'destacado' => false,
            'orden' => 1,
        ])->assertRedirect(route('services.index'));

        $service = Service::query()->where('nombre', 'Internet residencial')->firstOrFail();

        $this->patch(route('services.update', $service), [
            'nombre' => 'Internet fibra',
            'descripcion' => 'Conexión de fibra óptica',
            'descripcion_corta' => 'Internet por fibra',
            'categoria_id' => $category->id,
            'tipo' => 'internet',
            'es_recurrente' => true,
            'requiere_plan' => true,
            'precio_base' => '1600.00',
            'moneda' => 'DOP',
            'unidad_tiempo' => 'mes',
            'imagen' => 'https://example.test/internet.jpg',
            'caracteristicas' => ['Fibra óptica'],
            'activo' => true,
            'destacado' => true,
            'orden' => 1,
        ])->assertRedirect(route('services.index'));

        $this->post(route('services.plans.store'), [
            'nombre' => 'Fibra 100',
            'descripcion' => 'Plan de 100 Mbps',
            'categoria_id' => $category->id,
            'precio' => '1500.00',
            'moneda' => 'DOP',
            'subida_kbps' => 20000,
            'bajada_mbps' => 100,
            'detalles' => ['Instalación incluida'],
            'activo' => true,
            'orden' => 1,
        ])->assertRedirect(route('services.plans.index'));

        $plan = Plan::query()->where('nombre', 'Fibra 100')->firstOrFail();

        $this->patch(route('services.plans.update', $plan), [
            'nombre' => 'Fibra 100 Plus',
            'descripcion' => 'Plan de 100 Mbps',
            'categoria_id' => $category->id,
            'precio' => '1700.00',
            'moneda' => 'DOP',
            'subida_kbps' => 25000,
            'bajada_mbps' => 100,
            'detalles' => ['Instalación incluida', 'Soporte técnico'],
            'activo' => true,
            'orden' => 1,
        ])->assertRedirect(route('services.plans.index'));

        $this->patch(route('services.categories.status.update', $category))
            ->assertRedirect();
        $this->patch(route('services.status.update', $service))
            ->assertRedirect();
        $this->patch(route('services.plans.status.update', $plan))
            ->assertRedirect();

        $this->assertDatabaseHas('categorias', [
            'id' => $category->id,
            'nombre' => 'Internet residencial',
            'activo' => false,
        ]);
        $this->assertDatabaseHas('servicios', [
            'id' => $service->id,
            'nombre' => 'Internet fibra',
            'activo' => false,
        ]);
        $this->assertDatabaseHas('planes', [
            'id' => $plan->id,
            'nombre' => 'Fibra 100 Plus',
            'activo' => false,
        ]);
    }

    public function test_read_only_users_cannot_modify_catalog_records(): void
    {
        $reader = $this->createUserWithRole('read-only');
        $category = Category::query()->create([
            'nombre' => 'Consulta',
            'activo' => true,
            'orden' => 0,
        ]);

        $this->actingAs($reader)
            ->post(route('services.categories.store'), [
                'nombre' => 'No autorizado',
                'activo' => true,
                'orden' => 0,
            ])
            ->assertForbidden();

        $this->actingAs($reader)
            ->patch(route('services.categories.status.update', $category))
            ->assertForbidden();
    }

    private function createUserWithRole(string $slug): User
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());

        return $user;
    }
}
