import type { InertiaLinkProps } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import { toUrl } from '@/lib/utils';

export type IsCurrentUrlFn = (
    urlToCheck: NonNullable<InertiaLinkProps['href']>,
    currentUrl?: string,
    startsWith?: boolean,
) => boolean;

export type IsCurrentOrParentUrlFn = (
    urlToCheck: NonNullable<InertiaLinkProps['href']>,
    currentUrl?: string,
) => boolean;

export type WhenCurrentUrlFn = <TIfTrue, TIfFalse = null>(
    urlToCheck: NonNullable<InertiaLinkProps['href']>,
    ifTrue: TIfTrue,
    ifFalse?: TIfFalse,
) => TIfTrue | TIfFalse;

export type UseCurrentUrlReturn = {
    currentUrl: string;
    isCurrentUrl: IsCurrentUrlFn;
    isCurrentOrParentUrl: IsCurrentOrParentUrlFn;
    whenCurrentUrl: WhenCurrentUrlFn;
};

function normalizePath(path: string): string {
    if (path.length > 1) {
        return path.replace(/\/+$/, '');
    }

    return path;
}

function normalizedSearch(search: string): string {
    const parameters = [...new URLSearchParams(search).entries()].sort(
        ([leftKey, leftValue], [rightKey, rightValue]) =>
            leftKey.localeCompare(rightKey) ||
            leftValue.localeCompare(rightValue),
    );

    return new URLSearchParams(parameters).toString();
}

export function useCurrentUrl(): UseCurrentUrlReturn {
    const page = usePage();
    const currentUrlPath = new URL(
        page.url,
        typeof window !== 'undefined'
            ? window.location.origin
            : 'http://localhost',
    ).pathname;

    const isCurrentUrl: IsCurrentUrlFn = (
        urlToCheck: NonNullable<InertiaLinkProps['href']>,
        currentUrl?: string,
        startsWith: boolean = false,
    ) => {
        const urlToCompare = currentUrl ?? currentUrlPath;
        const urlString = toUrl(urlToCheck);
        const origin =
            typeof window !== 'undefined'
                ? window.location.origin
                : 'http://localhost';
        const targetUrl = urlString.startsWith('http')
            ? new URL(urlString)
            : new URL(urlString, origin);
        const targetPath = normalizePath(targetUrl.pathname);
        const targetSearch = normalizedSearch(targetUrl.search);
        const currentUrlObject = new URL(
            currentUrl ??
                (typeof window !== 'undefined'
                    ? window.location.href
                    : 'http://localhost'),
            origin,
        );
        const currentPath = normalizePath(currentUrlObject.pathname);
        const currentSearch = normalizedSearch(currentUrlObject.search);

        if (targetSearch !== '') {
            return targetPath === currentPath && targetSearch === currentSearch;
        }

        const comparePath = (path: string): boolean =>
            startsWith ? currentPath.startsWith(path) : path === currentPath;

        try {
            return comparePath(targetPath);
        } catch {
            return false;
        }
    };

    const isCurrentOrParentUrl: IsCurrentOrParentUrlFn = (
        urlToCheck: NonNullable<InertiaLinkProps['href']>,
        currentUrl?: string,
    ) => {
        return isCurrentUrl(urlToCheck, currentUrl, true);
    };

    const whenCurrentUrl: WhenCurrentUrlFn = <TIfTrue, TIfFalse = null>(
        urlToCheck: NonNullable<InertiaLinkProps['href']>,
        ifTrue: TIfTrue,
        ifFalse: TIfFalse = null as TIfFalse,
    ): TIfTrue | TIfFalse => {
        return isCurrentUrl(urlToCheck) ? ifTrue : ifFalse;
    };

    return {
        currentUrl: currentUrlPath,
        isCurrentUrl,
        isCurrentOrParentUrl,
        whenCurrentUrl,
    };
}
