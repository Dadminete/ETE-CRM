import { Link } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { Search, Star } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { cn, toUrl } from '@/lib/utils';
import type { SidebarNavItem } from '@/types';

type Destination = {
    title: string;
    href: NonNullable<SidebarNavItem['href']>;
    section: string;
    icon?: SidebarNavItem['icon'];
};

type Props = {
    items: SidebarNavItem[];
    favorites: string[];
    onToggleFavorite: (href: string) => void;
};

function getDestinations(items: SidebarNavItem[]): Destination[] {
    return items.flatMap((item) => {
        if (item.href && !item.disabled) {
            return [{
                title: item.title,
                href: item.href,
                section: 'General',
                icon: item.icon,
            }];
        }

        return (item.children ?? []).flatMap((child) =>
            child.href && !child.disabled
                ? [{
                      title: child.title,
                      href: child.href,
                      section: item.title,
                      icon: item.icon,
                  }]
                : [],
        );
    });
}

export function NavigationSearch({
    items,
    favorites,
    onToggleFavorite,
}: Props) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const destinations = useMemo(() => getDestinations(items), [items]);
    const normalizedQuery = query.trim().toLocaleLowerCase();
    const matchingDestinations = destinations.filter((destination) =>
        `${destination.title} ${destination.section} ${toUrl(destination.href)}`
            .toLocaleLowerCase()
            .includes(normalizedQuery),
    );
    const favoriteDestinations = destinations.filter((destination) =>
        favorites.includes(toUrl(destination.href)),
    );
    const otherDestinations = normalizedQuery
        ? matchingDestinations
        : destinations.filter(
              (destination) => !favorites.includes(toUrl(destination.href)),
          );

    useEffect(() => {
        function handleShortcut(event: KeyboardEvent) {
            if (
                (event.ctrlKey || event.metaKey) &&
                event.key.toLocaleLowerCase() === 'k'
            ) {
                event.preventDefault();
                setOpen((isOpen) => !isOpen);
            }
        }

        window.addEventListener('keydown', handleShortcut);

        return () => window.removeEventListener('keydown', handleShortcut);
    }, []);

    useEffect(() => {
        if (!open) {
            setQuery('');
        }
    }, [open]);

    function renderDestination(destination: Destination) {
        const href = toUrl(destination.href);
        const isFavorite = favorites.includes(href);
        const Icon = destination.icon;

        return (
            <div
                key={`${destination.section}-${href}`}
                className="group flex items-center gap-1 rounded-xl p-1 transition-colors hover:bg-accent/70"
            >
                <DialogClose asChild>
                    <Link
                        href={destination.href}
                        prefetch
                        className="flex min-w-0 flex-1 items-center gap-3 rounded-lg px-2 py-2 text-sm"
                    >
                        <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sidebar-accent text-sidebar-primary">
                            {Icon ? (
                                <Icon className="size-4" />
                            ) : (
                                <Search className="size-4" />
                            )}
                        </span>
                        <span className="grid min-w-0 flex-1 text-left">
                            <span className="truncate font-medium">
                                {destination.title}
                            </span>
                            <span className="truncate text-xs text-muted-foreground">
                                {destination.section}
                            </span>
                        </span>
                    </Link>
                </DialogClose>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={
                        isFavorite
                            ? `Quitar ${destination.title} de favoritos`
                            : `Guardar ${destination.title} en favoritos`
                    }
                    aria-pressed={isFavorite}
                    className={cn(
                        'size-8 shrink-0 text-muted-foreground opacity-60 transition-opacity group-hover:opacity-100 focus-visible:opacity-100',
                        isFavorite && 'text-amber-500 opacity-100',
                    )}
                    onClick={() => onToggleFavorite(href)}
                >
                    <Star
                        className="size-4"
                        fill={isFavorite ? 'currentColor' : 'none'}
                    />
                </Button>
            </div>
        );
    }

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <SidebarMenu>
                <SidebarMenuItem>
                    <DialogTrigger asChild>
                        <SidebarMenuButton
                            type="button"
                            tooltip={{ children: 'Buscar en el CRM' }}
                            className="h-10 rounded-xl border border-sidebar-border bg-background/80 px-2.5 text-sidebar-foreground shadow-sm hover:bg-sidebar-accent"
                        >
                            <Search className="size-4 text-sidebar-primary" />
                            <span className="group-data-[collapsible=icon]:hidden">
                                Buscar páginas
                            </span>
                            <kbd className="ml-auto rounded-md border border-sidebar-border bg-sidebar/70 px-1.5 py-0.5 text-[10px] text-muted-foreground group-data-[collapsible=icon]:hidden">
                                Ctrl K
                            </kbd>
                        </SidebarMenuButton>
                    </DialogTrigger>
                </SidebarMenuItem>
            </SidebarMenu>

            <DialogContent className="gap-0 overflow-hidden rounded-2xl p-0 sm:max-w-xl">
                <DialogHeader className="px-5 pt-5 pb-3">
                    <DialogTitle>Buscar en el CRM</DialogTitle>
                    <DialogDescription>
                        Encuentra rápidamente las secciones a las que tienes acceso.
                    </DialogDescription>
                </DialogHeader>

                <div className="relative border-y border-border/70 px-4">
                    <Search className="absolute top-1/2 left-5 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        autoFocus
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Buscar clientes, servicios, usuarios..."
                        aria-label="Buscar secciones"
                        className="h-12 border-0 bg-transparent pl-8 shadow-none focus-visible:border-0 focus-visible:ring-0"
                    />
                </div>

                <div className="max-h-[55vh] space-y-4 overflow-y-auto p-3">
                    {!normalizedQuery && favoriteDestinations.length > 0 && (
                        <section className="space-y-1">
                            <h3 className="px-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                                Favoritos
                            </h3>
                            {favoriteDestinations.map(renderDestination)}
                        </section>
                    )}

                    <section className="space-y-1">
                        <h3 className="px-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                            {normalizedQuery ? 'Resultados' : 'Secciones'}
                        </h3>
                        {otherDestinations.length > 0 ? (
                            otherDestinations.map(renderDestination)
                        ) : (
                            <p className="px-3 py-6 text-center text-sm text-muted-foreground">
                                No se encontraron secciones.
                            </p>
                        )}
                    </section>
                </div>

                <div className="flex items-center justify-between border-t border-border/70 bg-muted/30 px-5 py-3 text-xs text-muted-foreground">
                    <span>Ctrl K para buscar</span>
                    <span>Esc para cerrar</span>
                </div>
            </DialogContent>
        </Dialog>
    );
}
