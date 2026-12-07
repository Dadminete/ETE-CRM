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
import type { SidebarNavItem } from '@/types';

export function NavMain({
    items,
    title = 'CRM',
}: {
    items: SidebarNavItem[];
    title?: string;
}) {
    const { currentUrl, isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();
    const activeMenu = items.find((item) =>
        item.children?.some(
            (child) => child.href && isCurrentOrParentUrl(child.href),
        ),
    );
    const [openMenu, setOpenMenu] = useState<string | null>(
        activeMenu?.title ?? null,
    );

    useEffect(() => {
        setOpenMenu(activeMenu?.title ?? null);
    }, [activeMenu?.title, currentUrl]);

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>{title}</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) => {
                    if (item.children?.length) {
                        return (
                            <Collapsible
                                key={item.title}
                                asChild
                                open={openMenu === item.title}
                                onOpenChange={(open) =>
                                    setOpenMenu(open ? item.title : null)
                                }
                            >
                                <SidebarMenuItem>
                                    <CollapsibleTrigger asChild>
                                        <SidebarMenuButton
                                            tooltip={{
                                                children: item.title,
                                            }}
                                        >
                                            {item.icon && <item.icon />}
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
                                                    {child.href &&
                                                    !child.disabled ? (
                                                        <SidebarMenuSubButton
                                                            asChild
                                                            size="sm"
                                                            className="w-full min-w-0"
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
                                                                <span>
                                                                    {
                                                                        child.title
                                                                    }
                                                                </span>
                                                            </Link>
                                                        </SidebarMenuSubButton>
                                                    ) : (
                                                        <SidebarMenuSubButton
                                                            asChild
                                                            size="sm"
                                                            aria-disabled="true"
                                                            tabIndex={-1}
                                                            className="h-auto min-h-8 w-full min-w-0 cursor-not-allowed py-1 disabled:opacity-100"
                                                        >
                                                            <button
                                                                type="button"
                                                                disabled
                                                                className="flex w-full min-w-0 flex-col items-start gap-1 py-1"
                                                            >
                                                                <span className="w-full truncate">
                                                                    {
                                                                        child.title
                                                                    }
                                                                </span>
                                                                <span className="rounded bg-sidebar-accent px-1 py-0.5 text-[9px] font-medium text-sidebar-primary">
                                                                    En
                                                                    desarrollo
                                                                </span>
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
                                    isActive={isCurrentUrl(item.href)}
                                    tooltip={{ children: item.title }}
                                >
                                    <Link href={item.href} prefetch>
                                        {item.icon && <item.icon />}
                                        <span>{item.title}</span>
                                    </Link>
                                </SidebarMenuButton>
                            ) : (
                                <SidebarMenuButton
                                    disabled
                                    className="disabled:opacity-100"
                                    tooltip={{ children: item.title }}
                                >
                                    {item.icon && <item.icon />}
                                    <span>{item.title}</span>
                                    <span className="ml-auto shrink-0 rounded bg-sidebar-accent px-1 py-0.5 text-[9px] font-medium text-sidebar-primary">
                                        En desarrollo
                                    </span>
                                </SidebarMenuButton>
                            )}
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}
