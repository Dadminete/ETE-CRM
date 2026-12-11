import { Link, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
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
import { NavigationSearch } from '@/components/navigation-search';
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
import { toUrl } from '@/lib/utils';
import type { Auth, BankGroupNavItem, SidebarNavItem } from '@/types';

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
            { title: 'Cuentas y bancos', href: '/accounting?section=banks' },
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
            { title: 'Cajas y movimientos', href: '/accounting?section=cash' },
            { title: 'Gastos', href: '/expenses' },
            { title: 'Ingresos', href: '/invoices' },
        ],
    },
    {
        title: 'Clientes',
        icon: ContactRound,
        children: [
            { title: 'Dashboard Clientes', href: '/clients/dashboard' },
            {
                title: 'Crear Clientes',
                href: '/clients/create',
                isActive: false,
            },
            {
                title: 'Equipos & Servicios',
                href: '/clients/equipment-services',
            },
            { title: 'Listado Clientes', href: '/clients' },
            { title: 'Listado Inactivos', href: '/clients/inactive' },
            { title: 'Suscripciones', href: '/clients/subscriptions' },
        ],
    },
    {
        title: 'Contabilidad',
        icon: Calculator,
        children: [
            { title: 'Dashboard Contabilidad', href: '/accounting?section=accounting' },
            { title: 'Cuentas por Cobrar', href: '/invoices' },
            { title: 'Ingresos & Gastos', href: '/expenses' },
            { title: 'Traspasos', href: '/accounting?section=transfers' },
        ],
    },
    {
        title: 'Facturas',
        icon: Receipt,
        children: [
            { title: 'Facturas y cobros', href: '/invoices' },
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
            { title: 'Productos y ventas', href: '/stationery' },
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
        title: 'Servicios',
        icon: Package,
        children: [
            { title: 'Categorías', href: '/services/categories' },
            { title: 'Planes', href: '/services/plans' },
            { title: 'Servicios', href: '/services' },
        ],
    },
    {
        title: 'Seguridad',
        icon: ShieldCheck,
        children: [
            { title: 'Permisos', href: '/security/permissions' },
            { title: 'Roles', href: '/security/roles' },
            { title: 'Usuarios', href: '/users' },
        ],
    },
];

function hasAvailableDestination(item: SidebarNavItem): boolean {
    return (
        !item.disabled &&
        (item.href !== undefined ||
            item.children?.some((child) => child.href && !child.disabled) ===
                true)
    );
}

export function AppSidebar() {
    const { auth, bankGroups, activeBankId, activeBankAccountId } = usePage<{
        auth: Auth;
        bankGroups: BankGroupNavItem[];
        activeBankId: string | null;
        activeBankAccountId: string | null;
    }>().props;
    const [favoriteHrefs, setFavoriteHrefs] = useState<string[]>([]);
    const [loadedFavoritesKey, setLoadedFavoritesKey] = useState<string | null>(
        null,
    );
    const favoritesKey = `ete-crm:sidebar-favorites:${auth.user?.id ?? 'guest'}`;

    useEffect(() => {
        const storedFavorites =
            window.localStorage.getItem(favoritesKey)?.split('\n') ?? [];
        setFavoriteHrefs([...new Set(storedFavorites.filter(Boolean))]);
        setLoadedFavoritesKey(favoritesKey);
    }, [favoritesKey]);

    useEffect(() => {
        if (loadedFavoritesKey !== favoritesKey) {
            return;
        }

        window.localStorage.setItem(favoritesKey, favoriteHrefs.join('\n'));
    }, [favoriteHrefs, favoritesKey, loadedFavoritesKey]);

    const visibleNavItems = useMemo(
        () =>
            sidebarNavItems
                .filter((item) => {
                    if (item.title === 'Dashboard') {
                        return auth.canViewDashboard;
                    }

                    if (item.title === 'Clientes') {
                        return auth.canViewClients;
                    }

                    if (item.title === 'Seguridad') {
                        return auth.canManageRoles || auth.canViewUsers;
                    }

                    if (item.title === 'Servicios') {
                        return auth.canViewServices;
                    }

                    if (
                        item.title === 'Banco' ||
                        item.title === 'Cajas Chicas' ||
                        item.title === 'Contabilidad'
                    ) {
                        return auth.canViewAccounting;
                    }

                    if (item.title === 'Facturas') {
                        return auth.canViewInvoices;
                    }

                    if (item.title === 'Papelería') {
                        return auth.canViewStationery;
                    }

                    return true;
                })
                .map((item) =>
                    item.title === 'Banco'
                        ? {
                              ...item,
                              children: [
                                  ...item.children!,
                                  ...bankGroups.map((bank) => ({
                                      title: bank.nombre,
                                      href: `/accounting?section=banks&bank=${bank.id}`,
                                      disabled: false,
                                      isActive: bank.id === activeBankId,
                                      children: bank.accounts.map((account) => ({
                                          title: `${account.nombre} · ${account.tipo === 'tarjeta' ? 'Tarjeta' : account.tipo}`,
                                          href: `/accounting?section=banks&account=${account.id}`,
                                          disabled: false,
                                          isActive:
                                              account.id ===
                                              activeBankAccountId,
                                      })),
                                  })),
                              ],
                          }
                        : item.title === 'Clientes'
                        ? {
                              ...item,
                              children: item.children
                                  ?.filter(
                                      (child) =>
                                          child.title !== 'Crear Clientes' ||
                                          auth.canManageClients,
                                  )
                                  .filter(
                                      (child) =>
                                          ![
                                              'Equipos & Servicios',
                                              'Suscripciones',
                                          ].includes(child.title) ||
                                          auth.canViewServices,
                                  )
                                  .map((child) =>
                                      child.title === 'Listado Inactivos' &&
                                      (auth.inactiveClientsCount ?? 0) > 0
                                          ? {
                                                ...child,
                                                badge: auth.inactiveClientsCount!,
                                            }
                                          : child,
                                  ),
                          }
                        : item.title === 'Seguridad'
                          ? {
                                ...item,
                                children: item.children?.filter((child) =>
                                    child.title === 'Usuarios'
                                        ? auth.canViewUsers
                                        : auth.canManageRoles,
                                ),
                            }
                          : item,
                ),
        [
            auth.canManageClients,
            auth.canManageRoles,
            auth.canViewClients,
            auth.canViewDashboard,
            auth.canViewAccounting,
            bankGroups,
            activeBankId,
            activeBankAccountId,
            auth.canViewInvoices,
            auth.canViewStationery,
            auth.canViewServices,
            auth.canViewUsers,
            auth.inactiveClientsCount,
        ],
    );
    const availableNavItems = useMemo(
        () => visibleNavItems.filter(hasAvailableDestination),
        [visibleNavItems],
    );
    const upcomingNavItems = useMemo(
        () => visibleNavItems.filter((item) => !hasAvailableDestination(item)),
        [visibleNavItems],
    );
    const destinations = useMemo(
        () =>
            visibleNavItems.flatMap((item) => {
                if (item.href && !item.disabled) {
                    return [item];
                }

                return (item.children ?? []).flatMap((child) =>
                    child.href && !child.disabled
                        ? [{ ...child, icon: item.icon }]
                        : [],
                );
            }),
        [visibleNavItems],
    );
    const favoriteItems = useMemo(
        () =>
            destinations.filter((item) =>
                item.href ? favoriteHrefs.includes(toUrl(item.href)) : false,
            ),
        [destinations, favoriteHrefs],
    );

    function toggleFavorite(href: string) {
        setFavoriteHrefs((currentFavorites) =>
            currentFavorites.includes(href)
                ? currentFavorites.filter((favorite) => favorite !== href)
                : [...currentFavorites, href],
        );
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="border-b border-sidebar-border px-3 py-4">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="rounded-xl px-2 hover:bg-sidebar-accent/70"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <NavigationSearch
                    items={visibleNavItems}
                    favorites={favoriteHrefs}
                    onToggleFavorite={toggleFavorite}
                />
            </SidebarHeader>

            <SidebarContent className="gap-0 px-1 py-2">
                {favoriteItems.length > 0 && (
                    <NavMain title="Favoritos" items={favoriteItems} />
                )}
                <NavMain
                    title="Navegación"
                    items={availableNavItems}
                    storageKey={`ete-crm:sidebar-open:navigation:${auth.user?.id ?? 'guest'}`}
                />
                <div className="mx-5 my-1 h-px bg-sidebar-border/70" />
                <NavMain
                    title="Próximamente"
                    items={upcomingNavItems}
                    storageKey={`ete-crm:sidebar-open:upcoming:${auth.user?.id ?? 'guest'}`}
                />
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border bg-sidebar/80 px-2 py-3">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
