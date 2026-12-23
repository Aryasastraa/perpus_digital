import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/core/components/ui/button';

/**
 * Laravel's paginator, as an Inertia Resource collection sends it.
 *
 * Note `links` is an object of URLs, not the numbered array — that array
 * lives at `meta.links` and is not needed for prev/next.
 */
export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta?: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
    };
};

export const DataTablePagination = <T,>({ data }: { data: Paginated<T> }) => {
    const meta = data.meta;

    if (!meta) {
        return null;
    }

    const isFirst = meta.current_page === 1;
    const isLast = meta.current_page === meta.last_page;

    const prevUrl = data.links.prev;
    const nextUrl = data.links.next;

    const go = (url: string | null) => {
        if (url) {
            router.get(url, {}, { preserveState: true, replace: true });
        }
    };

    return (
        <div className="flex items-center justify-between">
            <p className="text-center text-xs text-slate-500 sm:text-left sm:text-sm">
                Showing{' '}
                <span className="font-semibold text-brand-primary">
                    {meta.from ?? 0}
                </span>
                {' – '}
                <span className="font-semibold text-brand-primary">
                    {meta.to ?? 0}
                </span>
                {' of '}
                <span className="font-semibold text-brand-primary">
                    {meta.total}
                </span>
                {' results'}
            </p>

            <div className="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => go(prevUrl)}
                    disabled={isFirst}
                    className="h-9 gap-1.5 rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 transition-all hover:border-brand-accent hover:bg-brand-accent/5 hover:text-brand-primary disabled:opacity-40"
                >
                    <ChevronLeft className="h-4 w-4" />
                    <span className="hidden sm:inline">Previous</span>
                </Button>

                <div className="flex h-9 items-center rounded-md border border-slate-200 bg-slate-50 px-4">
                    <span className="text-sm text-slate-500">
                        <span className="font-semibold text-brand-primary">
                            {meta.current_page}
                        </span>
                        <span className="mx-1.5 text-slate-300">/</span>
                        <span className="font-medium text-slate-500">
                            {meta.last_page}
                        </span>
                    </span>
                </div>

                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => go(nextUrl)}
                    disabled={isLast}
                    className="h-9 gap-1.5 rounded-md border border-slate-200 bg-white px-4 text-sm font-medium text-slate-600 transition-all hover:border-brand-accent hover:bg-brand-accent/5 hover:text-brand-primary disabled:opacity-40"
                >
                    <span className="hidden sm:inline">Next</span>
                    <ChevronRight className="h-4 w-4" />
                </Button>
            </div>
        </div>
    );
};
