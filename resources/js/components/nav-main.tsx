import { Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useEffect, useState } from 'react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import type { SidebarNavItem } from '@/types';

function hasActiveDestination(
    item: SidebarNavItem,
    isCurrentOrParentUrl: (href: string) => boolean,
): boolean {
    if (item.isActive) {
        return true;
    }

    if (item.href && isCurrentOrParentUrl(toUrl(item.href))) {
        return true;
    }

    return item.children?.some((child) =>
        hasActiveDestination(child, isCurrentOrParentUrl),
    ) ?? false;
}

export function NavMain({
    items,
    title = 'CRM',
    storageKey,
}: {
    items: SidebarNavItem[];
    title?: string;
    storageKey?: string;
}) {
    const { currentHref, isCurrentOrParentUrl, isCurrentUrl } =
        useCurrentUrl();
    const activeMenu = items.find((item) =>
        item.children?.some((child) =>
            hasActiveDestination(child, isCurrentOrParentUrl),
        ),
    );
    const [openMenu, setOpenMenu] = useState<string | null>(
        activeMenu?.title ?? null,
    );
    const [openNestedMenu, setOpenNestedMenu] = useState<string | null>(null);
    const activeNestedMenu = items
        .flatMap((item) => item.children ?? [])
        .find((item) => hasActiveDestination(item, isCurrentOrParentUrl));
    const [restoredStorageKey, setRestoredStorageKey] = useState<string | null>(
        null,
    );

    useEffect(() => {
        if (!storageKey || restoredStorageKey === storageKey) {
            return;
        }

        const savedMenu = window.localStorage.getItem(storageKey);
        const savedMenuExists = items.some((item) => item.title === savedMenu);
        setOpenMenu(activeMenu?.title ?? (savedMenuExists ? savedMenu : null));
        setRestoredStorageKey(storageKey);
    }, [activeMenu?.title, items, restoredStorageKey, storageKey]);

    useEffect(() => {
        if (activeMenu) {
            setOpenMenu(activeMenu.title);
        }
    }, [activeMenu?.title]);

    useEffect(() => {
        setOpenNestedMenu(activeNestedMenu?.title ?? null);
    }, [activeNestedMenu?.title, currentHref, items]);

    useEffect(() => {
        if (!storageKey || restoredStorageKey !== storageKey) {
            return;
        }

        if (openMenu) {
            window.localStorage.setItem(storageKey, openMenu);
        } else {
            window.localStorage.removeItem(storageKey);
        }
    }, [openMenu, restoredStorageKey, storageKey]);

    return (
        <SidebarGroup className="px-2 py-2">
            <SidebarGroupLabel className="px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-sidebar-foreground/45">
                {title}
            </SidebarGroupLabel>
            <SidebarMenu className="gap-1">
                {items.map((item) => {
                    const itemIsActive = item.href
                        ? isCurrentUrl(item.href)
                        : (item.children?.some(
                              (child) =>
                                  hasActiveDestination(
                                      child,
                                      isCurrentOrParentUrl,
                                  ),
                          ) ??
                          false);
                    const itemIsUpcoming =
                        item.disabled ||
                        (!item.href &&
                            !item.children?.some(
                                (child) => child.href && !child.disabled,
                            ));
                    const itemIcon = item.icon && (
                        <span
                            className={cn(
                                'flex size-7 shrink-0 items-center justify-center rounded-lg transition-colors',
                                itemIsActive
                                    ? 'bg-sidebar-primary text-sidebar-primary-foreground shadow-sm'
                                    : itemIsUpcoming
                                      ? 'bg-sidebar-accent/50 text-sidebar-foreground/40'
                                      : 'bg-sidebar-accent/70 text-sidebar-foreground/70 group-hover/menu-item:bg-sidebar-accent group-hover/menu-item:text-sidebar-accent-foreground',
                            )}
                        >
                            <item.icon className="size-4" />
                        </span>
                    );

                    if (item.children?.length) {
                        return (
                            <Collapsible
                                key={item.title}
                                asChild
                                open={
                                    openMenu === item.title ||
                                    activeMenu?.title === item.title
                                }
                                onOpenChange={(open) =>
                                    setOpenMenu(open ? item.title : null)
                                }
                            >
                                <SidebarMenuItem>
                                    <CollapsibleTrigger asChild>
                                        <SidebarMenuButton
                                            isActive={itemIsActive}
                                            tooltip={{
                                                children: item.title,
                                            }}
                                            className={cn(
                                                'relative h-10 rounded-xl px-2.5 text-[13px] transition-all duration-200',
                                                itemIsActive &&
                                                    'bg-sidebar-accent font-semibold text-sidebar-accent-foreground shadow-sm ring-1 ring-sidebar-border/80 before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-full before:bg-sidebar-primary',
                                                itemIsUpcoming &&
                                                    'text-sidebar-foreground/60 hover:text-sidebar-foreground',
                                            )}
                                        >
                                            {itemIcon}
                                            <span>{item.title}</span>
                                            <ChevronDown className="ml-auto transition-transform group-data-[state=open]/menu-item:rotate-180" />
                                        </SidebarMenuButton>
                                    </CollapsibleTrigger>
                                    <CollapsibleContent>
                                        <SidebarMenuSub>
                                            {item.children.map((child) => (
                                                <SidebarMenuSubItem
                                                    key={child.title}
                                                >
                                                    {child.children?.length ? (
                                                        <Collapsible
                                                            asChild
                                                            open={
                                                                openNestedMenu ===
                                                                    child.title ||
                                                                activeNestedMenu?.title ===
                                                                    child.title
                                                            }
                                                            onOpenChange={(open) =>
                                                                setOpenNestedMenu(
                                                                    open
                                                                        ? child.title
                                                                        : null,
                                                                )
                                                            }
                                                        >
                                                            <div>
                                                                <CollapsibleTrigger asChild>
                                                                    <SidebarMenuSubButton
                                                                        size="sm"
                                                                        className={cn(
                                                                            'h-8 w-full rounded-lg px-3 text-[12px]',
                                                                            'data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground',
                                                                        )}
                                                                        isActive={hasActiveDestination(
                                                                            child,
                                                                            isCurrentOrParentUrl,
                                                                        )}
                                                                    >
                                                                        <span className="min-w-0 flex-1 truncate">
                                                                            {child.title}
                                                                        </span>
                                                                        <ChevronDown className="ml-auto size-3 transition-transform group-data-[state=open]/menu-item:rotate-180" />
                                                                    </SidebarMenuSubButton>
                                                                </CollapsibleTrigger>
                                                                <CollapsibleContent>
                                                                    <div className="ml-3 border-l pl-2">
                                                                        {child.children.map(
                                                                            (nestedChild) =>
                                                                                nestedChild.href &&
                                                                                !nestedChild.disabled ? (
                                                                                    <SidebarMenuSubButton
                                                                                        key={
                                                                                            nestedChild.title
                                                                                        }
                                                                                        asChild
                                                                                        size="sm"
                                                                                        className={cn(
                                                                                            'relative h-8 w-full rounded-lg px-3 text-[11px]',
                                                                                            'data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground data-[active=true]:ring-1 data-[active=true]:ring-sidebar-border/70',
                                                                                            'data-[active=true]:before:absolute data-[active=true]:before:inset-y-1.5 data-[active=true]:before:left-0 data-[active=true]:before:w-0.5 data-[active=true]:before:rounded-full data-[active=true]:before:bg-sidebar-primary',
                                                                                        )}
                                                                                        isActive={
                                                                                            nestedChild.isActive ??
                                                                                            isCurrentUrl(
                                                                                                nestedChild.href,
                                                                                            )
                                                                                        }
                                                                                    >
                                                                                        <Link
                                                                                            href={
                                                                                                nestedChild.href
                                                                                            }
                                                                                            onClick={(
                                                                                                event,
                                                                                            ) => {
                                                                                                event.preventDefault();
                                                                                                window.location.assign(
                                                                                                    toUrl(
                                                                                                        nestedChild.href!,
                                                                                                    ),
                                                                                                );
                                                                                            }}
                                                                                        >
                                                                                            {
                                                                                                nestedChild.title
                                                                                            }
                                                                                        </Link>
                                                                                    </SidebarMenuSubButton>
                                                                                ) : null,
                                                                        )}
                                                                    </div>
                                                                </CollapsibleContent>
                                                            </div>
                                                        </Collapsible>
                                                    ) : child.href &&
                                                      !child.disabled ? (
                                                        <SidebarMenuSubButton
                                                            asChild
                                                            size="sm"
                                                            className={cn(
                                                                'relative h-8 w-full min-w-0 rounded-lg px-3 text-[12px] transition-colors',
                                                                'data-[active=true]:bg-sidebar-accent data-[active=true]:font-semibold data-[active=true]:text-sidebar-accent-foreground',
                                                                'data-[active=true]:before:absolute data-[active=true]:before:inset-y-1.5 data-[active=true]:before:left-0 data-[active=true]:before:w-0.5 data-[active=true]:before:rounded-full data-[active=true]:before:bg-sidebar-primary',
                                                            )}
                                                            isActive={
                                                                child.isActive ??
                                                                isCurrentUrl(
                                                                    child.href,
                                                                )
                                                            }
                                                        >
                                                            <Link
                                                                href={
                                                                    child.href
                                                                }
                                                                prefetch
                                                            >
                                                                <span className="min-w-0 flex-1 truncate">
                                                                    {child.title}
                                                                </span>
                                                                {child.badge !==
                                                                    undefined &&
                                                                    child.badge >
                                                                        0 && (
                                                                        <span className="ml-auto rounded-full bg-sidebar-primary/10 px-2 py-0.5 text-[10px] font-semibold leading-none text-sidebar-primary">
                                                                            {
                                                                                child.badge
                                                                            }
                                                                        </span>
                                                                    )}
                                                            </Link>
                                                        </SidebarMenuSubButton>
                                                    ) : (
                                                        <SidebarMenuSubButton
                                                            asChild
                                                            size="sm"
                                                            aria-disabled="true"
                                                            tabIndex={-1}
                                                            className="h-8 w-full min-w-0 cursor-not-allowed rounded-lg px-3 text-[12px] text-sidebar-foreground/45 disabled:opacity-100"
                                                        >
                                                            <button
                                                                type="button"
                                                                disabled
                                                                className="flex w-full min-w-0 items-center gap-2"
                                                            >
                                                                <span className="w-full truncate">{child.title}</span>
                                                                <span className="size-1.5 shrink-0 rounded-full bg-sidebar-foreground/25" />
                                                            </button>
                                                        </SidebarMenuSubButton>
                                                    )}
                                                </SidebarMenuSubItem>
                                            ))}
                                        </SidebarMenuSub>
                                    </CollapsibleContent>
                                </SidebarMenuItem>
                            </Collapsible>
                        );
                    }

                    return (
                        <SidebarMenuItem key={item.title}>
                            {item.href && !item.disabled ? (
                                <SidebarMenuButton
                                    asChild
                                    isActive={itemIsActive}
                                    tooltip={{ children: item.title }}
                                    className={cn(
                                        'relative h-10 rounded-xl px-2.5 text-[13px] transition-all duration-200',
                                        itemIsActive &&
                                            'bg-sidebar-accent font-semibold text-sidebar-accent-foreground shadow-sm ring-1 ring-sidebar-border/80 before:absolute before:inset-y-2 before:left-0 before:w-1 before:rounded-full before:bg-sidebar-primary',
                                    )}
                                >
                                    <Link href={item.href} prefetch>
                                        {itemIcon}
                                        <span>{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                            ) : (
                                <SidebarMenuButton
                                    disabled
                                    className="h-10 rounded-xl px-2.5 text-[13px] text-sidebar-foreground/50 disabled:opacity-100"
                                    tooltip={{ children: item.title }}
                                >
                                    {itemIcon}
                                    <span>{item.title}</span>
                                    <span className="ml-auto size-1.5 shrink-0 rounded-full bg-sidebar-foreground/25" />
                                </SidebarMenuButton>
                            )}
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
