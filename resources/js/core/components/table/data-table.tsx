import { router } from '@inertiajs/react';
import {
    flexRender,
    getCoreRowModel,
    useReactTable,
} from '@tanstack/react-table';
import type { ColumnDef, SortingState } from '@tanstack/react-table';
import { ArrowDown, ArrowUp, ChevronsUpDown, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { Input } from '@/core/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/core/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/core/components/ui/table';
import { DataTablePagination } from './data-table-pagination';
import type { Paginated } from './data-table-pagination';
import { FilterSelect } from './filter-select';
import type { SelectOption } from './filter-select';

export type TableFilter = {
    /** Query-string key this filter writes to, e.g. `role`. */
    key: string;
    label: string;
    allLabel: string;
    options: SelectOption[];

    /**
     * Drops the "all" entry, making this filter a required choice.
     *
     * Only for a filter whose unfiltered state is **not a valid view**. For an
     * ordinary filter, leave it off: hiding "all" there strands the reader in a subset with no
     * way back.
     */
    hideAll?: boolean;
};

type Props<TData> = {
    columns: ColumnDef<TData, unknown>[];
    data: Paginated<TData>;
    /** Where to send filter changes. Defaults to the current path. */
    url?: string;
    /**
     * Current query values, so inputs come back filled in.
     *
     * `sort` and `direction` are part of this: they are what the *server*
     * ordered by, and they drive which header shows its arrow. A column is
     * sortable when its `ColumnDef` sets `enableSorting` and the backing
     * service lists it as sortable — the header key sent as `sort` has to
     * match the key in that service's allowlist, or the sort is ignored.
     */
    filters?: Record<string, string | number | string[] | undefined>;
    /**
     * Dropdown filters this table offers.
     *
     * An older design took one boolean prop per filter (showRoleFilter and so
     * on), so every new module had to edit the shared component to gain one. Passing the filters as
     * data means it never has to change again.
     */
    tableFilters?: TableFilter[];
    /**
     * Filters this component does not know how to draw, rendered beside the
     * dropdowns.
     *
     * ⚠️ A slot rather than another entry in `TableFilter`. A date range is two
     * values and a calendar, a dropdown is one value and a list — expressing
     * both through one shape would mean a union every table has to switch on,
     * which is the one-boolean-per-filter design `tableFilters` replaced.
     */
    extraFilters?: ReactNode;
    /**
     * Rendered on its **own row below** the filter bar, when there is anything
     * to show.
     *
     * Below rather than in the row, because every control in that row is a `FilterShell`, whose 1px
     * border makes its box 30px around a 28px control — so anything else placed
     * beside them has to reproduce that border to sit level, and four attempts
     * to line up a bare set of chips all came out 2px short. A row of its own
     * has nothing to align with, which is the only version that cannot drift.
     *
     * ⚠️ For reporting a selection made elsewhere — the columns a grid is
     * filtered by — not for another control to fill in. Those belong in
     * `tableFilters` or `extraFilters`.
     */
    belowFilters?: ReactNode;
    /**
     * What an empty table says.
     *
     * ⚠️ The default assumes a search or a filter is to blame, which is right
     * for most listings and wrong for a table that has neither. Getting this
     * wrong is how a screen ends up telling staff to adjust filters that are
     * not on it — so a page with no filters is expected to pass its own words.
     */
    emptyTitle?: string;
    emptyDescription?: string;
    /**
     * A stable identity per row, used as the React key.
     *
     * ⚠️ Without this the key is the row's index, which is position rather than
     * identity: paging or filtering keeps the keys 0..n and React reuses the
     * previous page's cells for entirely different records. Tables whose rows
     * carry no id of their own may leave it off — index is a fair fallback when
     * nothing better exists — but any table holding two row kinds should pass
     * it, because index collisions there swap one kind for another.
     */
    getRowId?: (row: TData, index: number) => string;
    /**
     * Honour the `size` each `ColumnDef` declares, instead of letting content
     * decide the width.
     *
     * ⚠️ **Opt-in**, and that is the point. Every listing in the app relies on
     * columns sizing themselves to their content — a name column and a status
     * badge want different widths and neither states one — so switching this on
     * by default would relayout twenty screens to fix one. Only a table whose
     * columns are *meant* to be uniform asks for it.
     *
     * ⚠️ Turning it on sets `table-layout: fixed`, which is what makes a
     * declared width binding rather than a minimum. Without it a wide cell
     * still stretches its column and the sizes read as suggestions.
     */
    columnSizing?: boolean;
};

/** The arrow in a sortable header: current direction, or an idle hint. */
function SortIcon({ direction }: { direction: false | 'asc' | 'desc' }) {
    if (direction === 'asc') {
        return <ArrowUp className="h-3.5 w-3.5 text-brand-accent" />;
    }

    if (direction === 'desc') {
        return <ArrowDown className="h-3.5 w-3.5 text-brand-accent" />;
    }

    return (
        <ChevronsUpDown className="h-3.5 w-3.5 text-white/40 transition-colors group-hover:text-brand-accent" />
    );
}

/**
 * The width style for one sized cell.
 *
 * ⚠️ **A declared size is a proportion, not a floor.** Under `table-fixed` with
 * `min-w-full`, the browser scales every declared width by the same factor to
 * fill the container — so the leftover is shared across the columns in the
 * ratio they asked for, and a grid narrower than its container has no dead
 * space and no one stretched column at the end. That sharing is exactly what a
 * `minWidth` would prevent, which is why none is emitted here.
 *
 * ⚠️ Grids of many narrow columns rely on this: icon columns declared at the same
 * width stay equal to each other whatever the viewport does, so the icons keep
 * lining up. Pinning `minWidth` instead left the surplus on the last column,
 * which leaves a wide trailing header.
 *
 * ⚠️ `minSize` still does its job — TanStack clamps `getSize()` with it before
 * the value ever reaches here. It is simply not re-applied as a CSS floor.
 */
function sizing(size: number): React.CSSProperties {
    return { width: size };
}

export function DataTable<TData>({
    columns,
    data,
    url,
    filters = {},
    tableFilters = [],
    extraFilters,
    belowFilters,
    emptyTitle = 'No results found',
    emptyDescription = 'Try adjusting your search or filters',
    getRowId,
    columnSizing = false,
}: Props<TData>) {
    const target = url ?? window.location.pathname;
    const [search, setSearch] = useState(String(filters.search ?? ''));

    const go = (
        next: Record<string, string | number | string[] | undefined>,
    ) => {
        router.get(
            target,
            { ...filters, ...next },
            { preserveState: true, replace: true },
        );
    };

    // Debounced so typing does not fire a request per keystroke.
    useEffect(() => {
        if (String(filters.search ?? '') === search) {
            return;
        }

        const timer = setTimeout(
            () => go({ search: search || undefined }),
            300,
        );

        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    /**
     * Sorting is the server's answer, not local state.
     *
     * `filters.sort` is what the backend actually ordered by — it drops a
     * column its allowlist does not offer — so deriving the arrow from it means
     * a header can never show a sort that did not happen.
     */
    const sorting: SortingState = filters.sort
        ? [{ id: String(filters.sort), desc: filters.direction === 'desc' }]
        : [];

    const table = useReactTable({
        data: data.data,
        columns,
        getCoreRowModel: getCoreRowModel(),
        manualPagination: true,
        manualFiltering: true,
        // Rows arrive already ordered; sorting here would re-order the current
        // page only, which is the front-end-only sort this table must not do.
        manualSorting: true,
        enableSortingRemoval: false,
        // Opt-in, not opt-out. Sorting is only real if the service behind the
        // page allows the column, so a header offers it exactly when its
        // ColumnDef says `enableSorting: true` — defaulting to on would put a
        // clickable arrow on columns the backend silently ignores.
        //
        // ⚠️ As a *column default*, not the table-level `enableSorting`. The
        // table-level flag is a hard override in v8: it makes `getCanSort()`
        // false for every column no matter what the column asks for, so the
        // arrows never render at all. `defaultColumn` sets the fallback that a
        // column is free to override, which is what opt-in actually means.
        defaultColumn: { enableSorting: false },
        state: { sorting },
        onSortingChange: (updater) => {
            const next =
                typeof updater === 'function' ? updater(sorting) : updater;
            const column = next[0];

            // Back to page one: the row that was on page 3 under the old order
            // is somewhere else entirely under the new one.
            go({
                sort: column?.id,
                direction: column ? (column.desc ? 'desc' : 'asc') : undefined,
                page: undefined,
            });
        },
        getRowId,
    });

    return (
        <div className="space-y-4">
            <div
                data-tour="table-filters"
                className="flex flex-wrap items-center justify-between gap-3"
            >
                {/* Left: per-page + filters */}
                <div className="flex flex-wrap items-center gap-2">
                    <div className="flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 transition-colors hover:border-brand-accent/50">
                        <span className="text-xs font-semibold tracking-wide text-slate-400 uppercase">
                            Show
                        </span>
                        <div className="h-3.5 w-px bg-slate-200" />
                        <Select
                            value={String(filters.per_page ?? 10)}
                            onValueChange={(value) => go({ per_page: value })}
                        >
                            <SelectTrigger className="h-7 w-14 border-0 bg-transparent p-0 text-sm font-medium text-brand-primary shadow-none ring-0 focus:ring-0">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent className="rounded-md border border-slate-200 p-1 shadow-lg">
                                {[5, 10, 50, 100].map((size) => (
                                    <SelectItem
                                        key={size}
                                        value={size.toString()}
                                        className="rounded-lg text-sm"
                                    >
                                        {size}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>

                    {extraFilters}

                    {tableFilters.map((filter) => (
                        <FilterSelect
                            key={filter.key}
                            label={filter.label}
                            /*
                             * ⚠️ An **empty string counts as "all"**, not only a
                             * missing key. Controllers send `''` for a filter
                             * that is off — `'incomplete' => $request->boolean(…)
                             * ? '1' : ''` — and `??` only catches null/undefined,
                             * so the trigger matched no `SelectItem` and rendered
                             * blank. The filter looked broken while working
                             * perfectly.
                             */
                            value={String(filters[filter.key] ?? '') || 'all'}
                            onChange={(value) =>
                                go({
                                    [filter.key]:
                                        value === 'all' ? undefined : value,
                                })
                            }
                            options={filter.options}
                            allLabel={filter.allLabel}
                            hideAll={filter.hideAll}
                        />
                    ))}
                </div>

                {/* Right: search */}
                <div
                    data-tour="table-search"
                    className="flex items-center gap-2 rounded-md border border-slate-200 bg-white px-3 py-1 transition-colors focus-within:border-brand-accent/50 hover:border-brand-accent/50"
                >
                    <Search className="h-4 w-4 shrink-0 text-slate-400" />
                    <Input
                        placeholder="Search..."
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        className="h-7 w-56 border-0 bg-transparent p-0 text-sm shadow-none ring-0 placeholder:text-slate-400 focus-visible:ring-0"
                    />
                </div>
            </div>

            {belowFilters}

            <div
                data-tour="table"
                className="overflow-hidden rounded-md border border-slate-200 bg-white"
            >
                {/*
                 * ⚠️ `min-w-full w-auto`, which is not the same as either half
                 * on its own and needs both. `w-full` alone would divide the
                 * *container* among the columns under a fixed layout, shrinking
                 * every declared width until a sixteen-column grid is
                 * unreadable rather than scrolling; `w-auto` alone sizes to the
                 * columns and leaves dead space to the right of a narrow grid.
                 * A minimum of 100% with an automatic width does both: fill the
                 * container when the columns are narrower, overflow it (and let
                 * the container scroll) when they are wider.
                 *
                 * ⚠️ The slack is **shared across the columns in the ratio they
                 * declared**, not parked on one of them — see `sizing()`, which
                 * emits a width and no minimum for exactly that reason. Equal
                 * columns therefore stay equal at any viewport, which is what
                 * keeps a grid of status icons aligned..
                 */}
                <Table
                    className={
                        columnSizing
                            ? 'w-auto min-w-full table-fixed'
                            : undefined
                    }
                >
                    <TableHeader>
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow
                                key={headerGroup.id}
                                className="border-0 bg-brand-secondary hover:bg-brand-secondary"
                            >
                                {headerGroup.headers.map((header, i) => (
                                    <TableHead
                                        key={header.id}
                                        style={
                                            columnSizing
                                                ? sizing(header.getSize())
                                                : undefined
                                        }
                                        className={`py-4 text-sm font-semibold tracking-wide text-white/90 ${i === 0 ? 'pl-6' : ''} ${i === headerGroup.headers.length - 1 ? 'pr-6' : ''}`}
                                    >
                                        {!header.isPlaceholder &&
                                            (header.column.getCanSort() ? (
                                                <button
                                                    type="button"
                                                    onClick={header.column.getToggleSortingHandler()}
                                                    className="group inline-flex cursor-pointer items-center gap-1.5 text-left font-semibold select-none"
                                                    aria-label={`Sort by ${header.column.id}`}
                                                >
                                                    {flexRender(
                                                        header.column.columnDef
                                                            .header,
                                                        header.getContext(),
                                                    )}
                                                    <SortIcon
                                                        direction={header.column.getIsSorted()}
                                                    />
                                                </button>
                                            ) : (
                                                flexRender(
                                                    header.column.columnDef
                                                        .header,
                                                    header.getContext(),
                                                )
                                            ))}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>

                    <TableBody>
                        {table.getRowModel().rows.length ? (
                            table.getRowModel().rows.map((row, index) => (
                                <TableRow
                                    key={row.id}
                                    className={`border-b border-slate-100 transition-colors duration-150 last:border-0 hover:bg-brand-accent/5 ${index % 2 === 0 ? 'bg-white' : 'bg-slate-50/60'}`}
                                >
                                    {row.getVisibleCells().map((cell, i) => (
                                        <TableCell
                                            key={cell.id}
                                            data-tour={`col-${cell.column.id}`}
                                            style={
                                                columnSizing
                                                    ? sizing(
                                                          cell.column.getSize(),
                                                      )
                                                    : undefined
                                            }
                                            className={`py-3.5 text-sm text-slate-700 ${i === 0 ? 'pl-6' : ''} ${i === row.getVisibleCells().length - 1 ? 'pr-6' : ''}`}
                                        >
                                            {flexRender(
                                                cell.column.columnDef.cell,
                                                cell.getContext(),
                                            )}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : (
                            <TableRow className="hover:bg-transparent">
                                <TableCell
                                    colSpan={columns.length}
                                    className="h-40 text-center"
                                >
                                    <div className="flex flex-col items-center justify-center gap-3 text-slate-400">
                                        <div className="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100">
                                            <svg
                                                className="h-7 w-7 text-slate-300"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    strokeLinecap="round"
                                                    strokeLinejoin="round"
                                                    strokeWidth={1.5}
                                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                                />
                                            </svg>
                                        </div>
                                        <div>
                                            <p className="text-sm font-semibold text-slate-500">
                                                {emptyTitle}
                                            </p>
                                            <p className="mt-0.5 text-xs text-slate-400">
                                                {emptyDescription}
                                            </p>
                                        </div>
                                    </div>
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            <div data-tour="table-pagination">
                <DataTablePagination data={data} />
            </div>
        </div>
    );
}
