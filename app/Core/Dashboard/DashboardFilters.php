<?php

declare(strict_types=1);

namespace App\Core\Dashboard;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The filter bar's state, normalised once and handed to every widget.
 *
 * ⚠️ **A value object rather than the raw request array.** Passing an untyped
 * array straight off the query string into every widget means every widget
 * re-checks `! empty(...)` for itself, and a forgotten check reads as a number
 * that quietly ignores the filter above it.
 *
 * ⚠️ **Filters narrow; they never widen.** Everything here is applied *on top
 * of* a widget's own scoping, never instead of it. A filter is a question about
 * presentation, the scope is a question about entitlement, and the two must not
 * be able to trade places.
 *
 * Only the period ships. To add a control (say `?team_id=`): add a property
 * here, read it in `fromRequest()`, carry it in `previousPeriod()` and
 * `toArray()`, list it in `WidgetRegistry::filterControlsFor()`, and draw it in
 * `resources/js/modules/dashboard/components/filter-bar.tsx`.
 */
final readonly class DashboardFilters
{
    /**
     * ⚠️ **Both bounds are nullable, and null means unbounded** — the default
     * dashboard is all time. Each end is independent: a `from` alone reads
     * "since", a `to` alone "up to".
     */
    public function __construct(
        public ?CarbonInterface $from = null,
        public ?CarbonInterface $to = null,
    ) {}

    /**
     * Read the filter bar off the query string.
     */
    public static function fromRequest(Request $request): self
    {
        $to = self::date($request->string('to')->toString());
        $from = self::date($request->string('from')->toString());

        // A reversed range is a slip, not an empty result: showing nothing
        // would look identical to "no data in this period". Only meaningful
        // when both ends were given — one bound cannot be the wrong way round.
        if ($from !== null && $to !== null && $from->greaterThan($to)) {
            [$from, $to] = [$to, $from];
        }

        return new self(
            from: $from?->startOfDay(),
            to: $to?->endOfDay(),
        );
    }

    /**
     * The period immediately before this one, of the same length — the
     * denominator behind "12% vs previous period".
     *
     * ⚠️ **Null when the range is open at either end**, which is what "all time"
     * is. An unbounded period has no length, so there is no equal-length window
     * before it to compare against; the honest answer is that the comparison
     * does not exist. Callers show "no prior data" rather than a percentage.
     */
    public function previousPeriod(): ?self
    {
        if ($this->from === null || $this->to === null) {
            return null;
        }

        // `+1` because the range is inclusive of both ends: 1–31 Mar is 31
        // days, and the previous period must be the 31 days before it rather
        // than overlapping the 1st.
        $days = (int) $this->from->diffInDays($this->to) + 1;

        return new self(
            from: $this->from->copy()->subDays($days)->startOfDay(),
            to: $this->from->copy()->subDay()->endOfDay(),
        );
    }

    /**
     * Restrict a query to this period on the given column.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyTo(Builder $query, string $column): Builder
    {
        if ($this->from !== null) {
            $query->where($column, '>=', $this->from);
        }

        if ($this->to !== null) {
            $query->where($column, '<=', $this->to);
        }

        return $query;
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from?->toDateString(),
            'to' => $this->to?->toDateString(),
        ];
    }

    private static function date(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            // An unparseable date falls back to unbounded rather than
            // erroring: a mistyped URL should not 500 the landing screen.
            return null;
        }
    }
}
