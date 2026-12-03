import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';
import type { PaginationMeta } from '@/types';

export function withQuery(params: Record<string, string | number | null | undefined | (string | number)[]>, base?: string): string {
    const url = new URL(base ?? window.location.href, window.location.origin);

    for (const [key, value] of Object.entries(params)) {
        url.searchParams.delete(key);
        url.searchParams.delete(`${key}[]`);

        if (Array.isArray(value)) {
            value.forEach((v) => url.searchParams.append(`${key}[]`, String(v)));
        } else if (value !== null && value !== undefined && value !== '') {
            url.searchParams.set(key, String(value));
        }
    }

    return url.pathname + url.search;
}

export function Pagination({ meta, pageName = 'page', only, noun = 'results' }: { meta: PaginationMeta; pageName?: string; only?: string[]; noun?: string }) {
    if (meta.total === 0) {
        return null;
    }

    const go = (page: number) => router.get(withQuery({ [pageName]: page > 1 ? page : null }), {}, { preserveScroll: true, preserveState: true, only });

    return (
        <div className="flex items-center justify-between gap-4 px-4 py-3 text-sm text-muted-foreground">
            <span>
                {meta.from}–{meta.to} of {formatNumber(meta.total)} {noun}
            </span>
            {meta.last_page > 1 && (
                <div className="flex items-center gap-2">
                    <span className="hidden tabular-nums sm:inline">
                        Page {meta.current_page} of {meta.last_page}
                    </span>
                    <Button variant="outline" size="icon-sm" disabled={meta.current_page <= 1} onClick={() => go(meta.current_page - 1)} aria-label="Previous page">
                        <ChevronLeft />
                    </Button>
                    <Button variant="outline" size="icon-sm" disabled={meta.current_page >= meta.last_page} onClick={() => go(meta.current_page + 1)} aria-label="Next page">
                        <ChevronRight />
                    </Button>
                </div>
            )}
        </div>
    );
}
