<?php

declare(strict_types=1);

namespace App\Modules\User\Dashboard;

use App\Core\Dashboard\DashboardFilters;
use App\Core\Dashboard\DashboardWidget;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * New accounts across the selected period, as a bar chart.
 *
 * Payload shape (`bar-chart` component):
 * `series: list<{label, sublabel, total, segments?: list<{key, value}>}>` and
 * `legend: list<{key, label, color}>`. A series point without `segments` is drawn
 * as one bar in the first legend colour; give it `segments` to stack.
 *
 * ⚠️ **The bars span exactly the period the filter bar shows**, and the bucket
 * follows the span: days up to about three months, months beyond that.
 *
 * ⚠️ Grouped in **one** query with a date key, not one count per bucket.
 */
final class UsersTrendWidget extends DashboardWidget
{
    /** Above this many days the chart switches from daily bars to monthly ones. */
    private const GRANULARITY_CUTOFF_DAYS = 92;

    public function key(): string
    {
        return 'users-trend';
    }

    public function title(): string
    {
        return 'New accounts';
    }

    public function permission(): string
    {
        return 'user.dashboard';
    }

    public function component(): string
    {
        return 'bar-chart';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 10;
    }

    public function size(): string
    {
        return 'md';
    }

    public function icon(): string
    {
        return 'ChartNoAxesColumn';
    }

    public function filters(): array
    {
        return ['period'];
    }

    public function build(User $user, DashboardFilters $filters): array
    {
        $legend = [['key' => 'new', 'label' => 'New accounts', 'color' => '#2563eb']];

        [$start, $end] = $this->window($filters);

        // No accounts at all, and so no axis to draw one against.
        if ($start === null || $end === null) {
            return ['series' => [], 'legend' => $legend];
        }

        $daily = $start->diffInDays($end) <= self::GRANULARITY_CUTOFF_DAYS;

        $rows = User::query()
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            // ⚠️ `toBase()` **before** the selects: calling it last discards
            // every `selectRaw` added above it.
            ->toBase()
            ->selectRaw($this->bucketExpression($daily))
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('bucket')
            ->get()
            ->keyBy('bucket');

        // ⚠️ Buckets with no accounts must still appear as an empty bar: a
        // chart that omits them turns a quiet day into a missing one.
        $series = [];
        $cursor = $daily ? $start->copy()->startOfDay() : $start->copy()->startOfMonth();
        $last = $daily ? $end->copy()->startOfDay() : $end->copy()->startOfMonth();

        while ($cursor->lessThanOrEqualTo($last)) {
            $row = $rows->get($cursor->format($daily ? 'Y-m-d' : 'Y-m'));

            $series[] = [
                'label' => $cursor->format($daily ? 'j M' : 'M'),
                'sublabel' => $cursor->format('Y'),
                'total' => (int) ($row->total ?? 0),
            ];

            // ⚠️ Reassigned, not just called: with immutable dates (the
            // application default) `addDay()` returns a new instance, and a bare
            // call would loop forever.
            $cursor = $daily ? $cursor->addDay() : $cursor->addMonth();
        }

        return ['series' => $series, 'legend' => $legend];
    }

    /**
     * The range the bars cover: the selected period, or — where an end is open
     * — the extent of the data itself.
     *
     * @return array{0: ?CarbonInterface, 1: ?CarbonInterface}
     */
    private function window(DashboardFilters $filters): array
    {
        if ($filters->from !== null && $filters->to !== null) {
            return [$filters->from, $filters->to];
        }

        $extent = User::query()
            ->toBase()
            ->selectRaw('MIN(created_at) AS first_at')
            ->selectRaw('MAX(created_at) AS last_at')
            ->first();

        $first = $extent?->first_at === null ? null : Carbon::parse((string) $extent->first_at);
        $latest = $extent?->last_at === null ? null : Carbon::parse((string) $extent->last_at);

        return [$filters->from ?? $first, $filters->to ?? $latest];
    }

    /**
     * A driver-aware `YYYY-MM-DD` or `YYYY-MM` bucket.
     *
     * ⚠️ Every arm is a literal string chosen by a boolean, never a format
     * assembled at runtime. All three common drivers are covered because a
     * driver-specific expression is exactly what passes on SQLite and fails on
     * MySQL.
     *
     * @return literal-string
     */
    private function bucketExpression(bool $daily): string
    {
        $driver = DB::connection()->getDriverName();

        if ($daily) {
            return match ($driver) {
                'sqlite' => "strftime('%Y-%m-%d', created_at) AS bucket",
                'pgsql' => "to_char(created_at, 'YYYY-MM-DD') AS bucket",
                default => "DATE_FORMAT(created_at, '%Y-%m-%d') AS bucket",
            };
        }

        return match ($driver) {
            'sqlite' => "strftime('%Y-%m', created_at) AS bucket",
            'pgsql' => "to_char(created_at, 'YYYY-MM') AS bucket",
            default => "DATE_FORMAT(created_at, '%Y-%m') AS bucket",
        };
    }
}
