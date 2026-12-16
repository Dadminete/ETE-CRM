<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            'dashboard.view' => [
                'label' => 'Ver panel',
                'module' => 'dashboard',
                'description' => 'Acceder al panel principal del CRM.',
            ],
            'users.view' => [
                'label' => 'Ver usuarios',
                'module' => 'users',
                'description' => 'Consultar el directorio y los perfiles de usuarios.',
            ],
            'users.manage' => [
                'label' => 'Administrar usuarios',
                'module' => 'users',
                'description' => 'Crear cuentas. La asignación de roles requiere también administrar roles y permisos.',
            ],
            'roles.manage' => [
                'label' => 'Administrar roles y permisos',
                'module' => 'users',
                'description' => 'Crear roles y configurar los permisos del sistema.',
            ],
            'clients.view' => [
                'label' => 'Ver clientes',
                'module' => 'clients',
                'description' => 'Consultar clientes y sus perfiles.',
            ],
            'clients.manage' => [
                'label' => 'Administrar clientes',
                'module' => 'clients',
                'description' => 'Crear y actualizar clientes.',
            ],
            'services.view' => [
                'label' => 'Ver servicios',
                'module' => 'services',
                'description' => 'Consultar servicios, planes, suscripciones y equipos.',
            ],
            'services.manage' => [
                'label' => 'Administrar servicios',
                'module' => 'services',
                'description' => 'Administrar servicios, planes, suscripciones y equipos.',
            ],
            'invoices.view' => [
                'label' => 'Ver facturas',
                'module' => 'billing',
                'description' => 'Consultar facturas y cuentas por cobrar.',
            ],
            'invoices.manage' => [
                'label' => 'Administrar facturas',
                'module' => 'billing',
                'description' => 'Crear y administrar facturas.',
            ],
            'payments.view' => [
                'label' => 'Ver pagos',
                'module' => 'billing',
                'description' => 'Consultar pagos registrados.',
            ],
            'payments.record' => [
                'label' => 'Registrar pagos',
                'module' => 'billing',
                'description' => 'Registrar pagos de clientes.',
            ],
            'accounting.view' => [
                'label' => 'Ver contabilidad',
                'module' => 'accounting',
                'description' => 'Consultar cuentas, asientos y saldos financieros.',
            ],
            'accounting.manage' => [
                'label' => 'Administrar contabilidad',
                'module' => 'accounting',
                'description' => 'Crear cuentas financieras y registrar traspasos.',
            ],
            'stationery.view' => [
                'label' => 'Ver papelería',
                'module' => 'stationery',
                'description' => 'Consultar productos, inventario y ventas de papelería.',
            ],
            'stationery.manage' => [
                'label' => 'Administrar papelería',
                'module' => 'stationery',
                'description' => 'Crear productos y registrar ventas de papelería.',
            ],
            'expenses.view' => [
                'label' => 'Ver ingresos y gastos',
                'module' => 'expenses',
                'description' => 'Consultar ingresos y gastos registrados.',
            ],
            'expenses.manage' => [
                'label' => 'Administrar ingresos y gastos',
                'module' => 'expenses',
                'description' => 'Registrar, corregir y anular ingresos y gastos.',
            ],
            'routers.view' => [
                'label' => 'Consultar routers',
                'module' => 'network',
                'description' => 'Consultar información de routers de red.',
            ],
        ];

        foreach ($definitions as $name => $attributes) {
            $permission = Permission::query()->firstOrNew(['name' => $name]);
            $permission->fill([
                ...$attributes,
                'is_system' => true,
                'is_active' => $permission->exists ? $permission->is_active : true,
            ])->save();
        }

        $roles = [
            'administrator' => [
                'name' => 'Administrador',
                'description' => 'Acceso administrativo completo al CRM.',
            ],
            'operator' => [
                'name' => 'Operador',
                'description' => 'Gestiona la operación diaria sin administrar accesos.',
            ],
            'read-only' => [
                'name' => 'Solo lectura',
                'description' => 'Consulta información sin modificarla.',
            ],
        ];

        foreach ($roles as $slug => $attributes) {
            $role = Role::query()->firstOrNew(['slug' => $slug]);
            $wasCreated = ! $role->exists;
            $role->fill([
                'name' => $role->exists ? $role->name : $attributes['name'],
                'description' => $role->exists
                    ? $role->description
                    : $attributes['description'],
                'is_system' => true,
                'is_active' => $role->exists ? $role->is_active : true,
            ])->save();
            $roles[$slug] = $role;

            if ($wasCreated && $slug !== 'administrator') {
                $role->permissions()->sync(
                    $slug === 'operator'
                        ? Permission::query()->whereIn('name', [
                            'dashboard.view',
                            'clients.view',
                            'clients.manage',
                            'services.view',
                            'services.manage',
                            'invoices.view',
                            'payments.view',
                            'payments.record',
                            'accounting.view',
                            'stationery.view',
                            'stationery.manage',
                            'expenses.view',
                            'expenses.manage',
                        ])->pluck('id')
                        : Permission::query()->whereIn('name', [
                            'dashboard.view',
                            'clients.view',
                            'services.view',
                            'invoices.view',
                            'payments.view',
                            'accounting.view',
                            'stationery.view',
                            'expenses.view',
                        ])->pluck('id'),
                );
            }
        }

        $permissions = Permission::query()
            ->whereIn('name', array_keys($definitions))
            ->get()
            ->keyBy('name');

        $roles['administrator']->permissions()->syncWithoutDetaching($permissions->pluck('id'));
    }
}
