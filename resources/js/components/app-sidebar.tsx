import { Link, usePage } from '@inertiajs/react';
import {
    Briefcase,
    Calculator,
    ContactRound,
    Database,
    Landmark,
    LayoutDashboard,
    Network,
    Package,
    Receipt,
    Settings,
    ShieldCheck,
    ShoppingBag,
    Wallet,
    Wrench,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { Auth, SidebarNavItem } from '@/types';

const sidebarNavItems: SidebarNavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutDashboard,
    },
    {
        title: 'Averías',
        icon: Wrench,
        children: [
            { title: 'Cerrar Averías', disabled: true },
            { title: 'Crear Avería', disabled: true },
            { title: 'Listado Averías', disabled: true },
        ],
    },
    {
        title: 'Banco',
        icon: Landmark,
        children: [
            { title: 'Dashboard Bancos', disabled: true },
            { title: 'Gestión de Banco', disabled: true },
        ],
    },
    {
        title: 'Base de Datos',
        icon: Database,
        disabled: true,
    },
    {
        title: 'Cajas Chicas',
        icon: Wallet,
        children: [
            { title: 'Apertura & Cierre', disabled: true },
            { title: 'Dashboard Cajas', disabled: true },
            { title: 'Listado Cajas', disabled: true },
            { title: 'Reporte de Gastos', disabled: true },
            { title: 'Reporte de Ingresos', disabled: true },
            { title: 'Resolución Discrepancias', disabled: true },
        ],
    },
    {
        title: 'Clientes',
        icon: ContactRound,
        children: [
            { title: 'Crear Clientes', href: '/clients', isActive: false },
            { title: 'Dashboard Clientes', disabled: true },
            {
                title: 'Equipos & Servicios',
                href: '/clients/equipment-services',
            },
            { title: 'Listado Clientes', href: '/clients' },
            { title: 'Listado Inactivos', href: '/clients/inactive' },
            { title: 'Suscripciones', disabled: true },
        ],
    },
    {
        title: 'Contabilidad',
        icon: Calculator,
        children: [
            { title: 'Ajustes Financieros', disabled: true },
            { title: 'Categorías Cuentas', disabled: true },
            { title: 'Cuentas Contables', disabled: true },
            { title: 'Cuentas por Cobrar', disabled: true },
            { title: 'Cuentas por Pagar', disabled: true },
            { title: 'Dashboard Contabilidad', disabled: true },
            { title: 'Finanzas', disabled: true },
            { title: 'Ingresos & Gastos', disabled: true },
            { title: 'Traspasos', disabled: true },
        ],
    },
    {
        title: 'Facturas',
        icon: Receipt,
        children: [
            { title: 'Crear Facturas', disabled: true },
            { title: 'Dashboard Facturas', disabled: true },
            { title: 'Facturas Anuladas', disabled: true },
            { title: 'Facturas Pagas', disabled: true },
            { title: 'Facturas Pendientes', disabled: true },
            { title: 'Pagar Facturas', disabled: true },
            { title: 'Pagos Parciales', disabled: true },
            { title: 'Pagos por Mes', disabled: true },
            { title: 'Recordatorio de Pago', disabled: true },
        ],
    },
    {
        title: 'Herramientas',
        icon: Settings,
        disabled: true,
    },
    {
        title: 'Papelería',
        icon: ShoppingBag,
        children: [
            { title: 'Categorías', disabled: true },
            { title: 'Dashboard Papelería', disabled: true },
            { title: 'Listado Papelería', disabled: true },
            { title: 'Listado de Ventas', disabled: true },
            { title: 'Productos', disabled: true },
            { title: 'Ventas', disabled: true },
        ],
    },
    {
        title: 'RB Mikrotiks',
        icon: Network,
        children: [
            { title: 'Clientes', disabled: true },
            { title: 'Consumos RB', disabled: true },
            { title: 'Dashboard MK', disabled: true },
            { title: 'Lista Routers', disabled: true },
            { title: 'Log RB', disabled: true },
            { title: 'Netwatch', disabled: true },
        ],
    },
    {
        title: 'RR.HH.',
        icon: Briefcase,
        children: [
            { title: 'Comisiones', disabled: true },
            { title: 'Empleados', disabled: true },
            { title: 'Nómina', disabled: true },
            { title: 'Préstamos', disabled: true },
        ],
    },
    {
        title: 'Seguridad',
        icon: ShieldCheck,
        children: [
            { title: 'Permisos', disabled: true },
            { title: 'Roles', disabled: true },
            { title: 'Usuarios', href: '/users' },
        ],
    },
    {
        title: 'Servicios',
        icon: Package,
        children: [
            { title: 'Categorías', href: '/services/categories' },
            { title: 'Planes', href: '/services/plans' },
            { title: 'Servicios', href: '/services' },
        ],
    },
];

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const visibleNavItems = sidebarNavItems.filter((item) => {
        if (item.title === 'Clientes') {
            return auth.canViewClients;
        }

        if (item.title === 'Seguridad') {
            return auth.canViewUsers;
        }

        if (item.title === 'Servicios') {
            return auth.canViewServices;
        }

        return true;
    });

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain title="Menú principal" items={visibleNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
