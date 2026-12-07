import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type CatalogPaginationData = {
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
};

export function CatalogPagination({
    pagination,
    itemLabel,
}: {
    pagination: CatalogPaginationData;
    itemLabel: string;
}) {
    return (
        <div className="mt-4 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between">
            <p className="text-xs text-muted-foreground">
                {pagination.from ?? 0}–{pagination.to ?? 0} de{' '}
                {pagination.total} {itemLabel}
            </p>
            <nav
                aria-label={`Paginación de ${itemLabel}`}
                className="flex flex-wrap items-center gap-1"
            >
                {pagination.links.map((link, index) => {
                    const label = link.label
                        .replace('&laquo;', '‹')
                        .replace('&raquo;', '›')
                        .replace('Previous', 'Anterior')
                        .replace('Next', 'Siguiente');

                    return link.url ? (
                        <Button
                            key={`${link.label}-${index}`}
                            asChild
                            size="sm"
                            variant={link.active ? 'default' : 'outline'}
                        >
                            <Link href={link.url} preserveScroll>
                                {label}
                            </Link>
                        </Button>
                    ) : (
                        <Button
                            key={`${link.label}-${index}`}
                            size="sm"
                            variant="outline"
                            disabled
                        >
                            {label}
                        </Button>
                    );
                })}
            </nav>
        </div>
    );
}
