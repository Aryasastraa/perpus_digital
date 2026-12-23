<?php

declare(strict_types=1);

namespace App\Core\Database;

use Illuminate\Http\Request;

/**
 * The `sort` / `direction` pair a listing was asked for.
 *
 * Sorting is decided on the server, so the column name arrives as user input
 * and can never be interpolated into a query as-is. Every listing therefore
 * hands {@see resolve()} an allowlist mapping the column key the table header
 * sends to the SQL expression it is allowed to order by; anything not in that
 * map falls back to the listing's own default. A header can be made sortable
 * only by adding it to that map, which is the point.
 */
final readonly class SortRequest
{
    /**
     * @param  'asc'|'desc'  $direction
     */
    private function __construct(
        public ?string $column,
        public string $direction,
    ) {}

    /**
     * Read `sort` and `direction` off the request.
     *
     * The column is kept as the *key* the client sent — it is checked against
     * the allowlist later, by {@see column()}, not here.
     */
    public static function fromRequest(Request $request): self
    {
        $column = $request->string('sort')->toString() ?: null;
        $direction = strtolower($request->string('direction')->toString());

        return new self(
            $column,
            $direction === 'desc' ? 'desc' : 'asc',
        );
    }

    /**
     * The SQL column to order by, or null when the request asked for a column
     * this listing does not offer.
     *
     * @param  array<string, string>  $sortable  Header key => orderable column.
     */
    public function column(array $sortable): ?string
    {
        // Guarded, not just null-coalesced: `$sortable[null]` is an array
        // offset of null, which PHP 8.4 deprecates rather than treating as a
        // miss — and a listing asked for no sort at all is the common case.
        if ($this->column === null) {
            return null;
        }

        return $sortable[$this->column] ?? null;
    }

    /**
     * What to echo back to the front end so the header renders its arrow.
     *
     * Only reflects a column the listing actually honoured: echoing the raw
     * input would leave a header showing a sort that never happened.
     *
     * @param  array<string, string>  $sortable
     * @return array{sort: string|null, direction: string|null}
     */
    public function toFilters(array $sortable): array
    {
        $applied = $this->column($sortable) !== null;

        return [
            'sort' => $applied ? $this->column : null,
            'direction' => $applied ? $this->direction : null,
        ];
    }
}
