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
            'dashboard.view' => ['label' => 'Ver panel', 'module' => 'dashboard'],
            'users.view' => ['label' => 'Ver usuarios', 'module' => 'users'],
            'users.manage' => ['label' => 'Administrar usuarios', 'module' => 'users'],
            'roles.manage' => ['label' => 'Administrar roles y permisos', 'module' => 'users'],
            'clients.view' => ['label' => 'Ver clientes', 'module' => 'clients'],
            'clients.manage' => ['label' => 'Administrar clientes', 'module' => 'clients'],
            'services.view' => ['label' => 'Ver servicios', 'module' => 'services'],
            'services.manage' => ['label' => 'Administrar servicios', 'module' => 'services'],
            'invoices.view' => ['label' => 'Ver facturas', 'module' => 'billing'],
            'invoices.manage' => ['label' => 'Administrar facturas', 'module' => 'billing'],
            'payments.view' => ['label' => 'Ver pagos', 'module' => 'billing'],
            'payments.record' => ['label' => 'Registrar pagos', 'module' => 'billing'],
            'routers.view' => ['label' => 'Consultar routers', 'module' => 'network'],
        ];

        foreach ($definitions as $name => $attributes) {
            Permission::query()->updateOrCreate(
                ['name' => $name],
                [
                    ...$attributes,
                    'description' => null,
                    'is_system' => true,
                    'is_active' => true,
                ],
            );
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
            $roles[$slug] = Role::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    ...$attributes,
                    'is_system' => true,
                    'is_active' => true,
                ],
            );
        }

        $permissions = Permission::query()
            ->whereIn('name', array_keys($definitions))
            ->get()
            ->keyBy('name');

        $roles['administrator']->permissions()->sync($permissions->pluck('id'));
        $roles['operator']->permissions()->sync(
            $permissions
                ->only([
                    'dashboard.view',
                    'clients.view',
                    'clients.manage',
                    'services.view',
                    'services.manage',
                    'invoices.view',
                    'payments.view',
                    'payments.record',
                ])
                ->pluck('id'),
        );
        $roles['read-only']->permissions()->sync(
            $permissions
                ->only([
                    'dashboard.view',
                    'clients.view',
                    'services.view',
                    'invoices.view',
                    'payments.view',
                ])
                ->pluck('id'),
        );
    }
}
