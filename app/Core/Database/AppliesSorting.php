<?php

declare(strict_types=1);

namespace App\Core\Database;

use Illuminate\Database\Eloquent\Builder;

/**
 * Applies a {@see SortRequest} to a listing query.
 *
 * Used by the services behind every sortable table: they own the allowlist of
 * sortable columns, so the header can only ever order by something the service
 * has explicitly published.
 */
trait AppliesSorting
{
    /**
     * Order by the requested column when the listing offers it, and by the
     * listing's own default when it does not.
     *
     * The default is applied as a *secondary* key even when a sort is honoured,
     * so rows that tie on the sorted column keep a stable order across pages —
     * without it, paging through a column with repeated values (a status, a
     * nationality) can show the same row twice and skip another.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, string>  $sortable  Header key => orderable column.
     * @param  string  $default  Column ordered by when nothing valid was asked for.
     * @param  'asc'|'desc'  $defaultDirection
     * @return Builder<TModel>
     */
    protected function applySort(
        Builder $query,
        ?SortRequest $sort,
        array $sortable,
        string $default,
        string $defaultDirection = 'asc',
    ): Builder {
        $column = $sort?->column($sortable);

        if ($column === null) {
            return $query->orderBy($default, $defaultDirection);
        }

        $query->orderBy($column, $sort->direction);

        return $column === $default
            ? $query
            : $query->orderBy($default, $defaultDirection);
    }
}
