import { router } from '@inertiajs/react';
import { RotateCcw, SlidersHorizontal } from 'lucide-react';
import { FilterDateRange } from '@/core/components/table/filter-date-range';
import { Button } from '@/core/components/ui/button';
import type { FilterControl, FilterState } from '../types';

type Props = {
    controls: FilterControl[];
    filters: FilterState;
};

/**
 * Only the controls the backend asked for: `controls` is the union of what the
 * visible widgets declare, so nobody gets a control that changes nothing.
 *
 * Each control applies immediately — there is no apply step — and the bar reads
 * its state straight from the server's `filters` prop, so what is on screen is
 * always what the numbers below were built from.
 *
 * To add a control (a status dropdown, say): add its name to `FilterControl`,
 * its value to `FilterState` and `DashboardFilters`, return it from the widgets'
 * `filterControls()`, and draw it here.
 */
export const FilterBar = ({ controls, filters }: Props) => {
    if (controls.length === 0) {
        return null;
    }

    const apply = (next: Partial<FilterState>) =>
        router.get('/dashboard', clean({ ...filters, ...next }), {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });

    // Reset stays hidden until something is set, so it never offers to undo
    // nothing.
    const dirty = Object.values(filters).some(
        (value) => value !== null && value !== '',
    );

    return (
        <div
            className="flex flex-wrap items-center gap-2 rounded-lg border bg-card p-3"
            data-tour="dashboard-filters"
        >
            <span className="flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                <SlidersHorizontal className="size-3.5" />
                Filters
            </span>

            {controls.includes('period') && (
                <FilterDateRange
                    label="Period"
                    from={filters.from ?? ''}
                    until={filters.to ?? ''}
                    onChange={(range) =>
                        apply({ from: range.from ?? '', to: range.until ?? '' })
                    }
                />
            )}

            {dirty && (
                <Button
                    variant="ghost"
                    size="sm"
                    className="h-9 text-xs text-muted-foreground"
                    onClick={() =>
                        router.get(
                            '/dashboard',
                            {},
                            {
                                preserveState: true,
                                preserveScroll: true,
                                replace: true,
                            },
                        )
                    }
                >
                    <RotateCcw className="size-3.5" />
                    Reset
                </Button>
            )}
        </div>
    );
};

/** Drop nulls so the URL carries only what is actually set. */
const clean = (state: FilterState): Record<string, string | number> => {
    const out: Record<string, string | number> = {};

    for (const [key, value] of Object.entries(state)) {
        if (value !== null && value !== '') {
            out[key] = value;
        }
    }

    return out;
};
