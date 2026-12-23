<?php

declare(strict_types=1);

namespace App\Modules\Log\Services;

use App\Core\Database\AppliesSorting;
use App\Core\Database\SortRequest;
use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Models\SystemLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * Reading the log.
 *
 * No `visibleTo` scope: a log row belongs to the system rather than to any
 * one tenant's data, so reach is settled by `log.view` alone. If your system is
 * multi-tenant, decide deliberately whether log rows should be narrowed — doing
 * so here would hide failures an administrator is looking for.
 */
final class SystemLogQuery
{
    use AppliesSorting;

    /** @var array<string, string> */
    public const SORTABLE = [
        'created_at' => 'created_at',
        'level' => 'level',
        'module' => 'module',
    ];

    /**
     * @param  array{search?: string|null, level?: string|null, event?: string|null, module?: string|null, from?: string|null, until?: string|null}  $filters
     * @return LengthAwarePaginator<int, SystemLog>
     */
    public function paginate(
        array $filters = [],
        int $perPage = 25,
        ?SortRequest $sort = null,
    ): LengthAwarePaginator {
        $query = SystemLog::query()
            ->search($filters['search'] ?? null)

            /*
             * ⚠️ "At least", not "equal to". The reader's question is "show me
             * anything at least this bad" — picking Warning and being shown
             * warnings while errors are hidden is the opposite of what the
             * filter appears to promise.
             */
            ->atLeast(LogLevel::tryFrom((string) ($filters['level'] ?? '')))

            ->when(
                LogEvent::tryFrom((string) ($filters['event'] ?? '')),
                fn ($query, LogEvent $event) => $query->where('event', $event->value),
            )
            ->when(
                ($filters['module'] ?? '') !== '' && ($filters['module'] ?? null) !== null,
                fn ($query) => $query->where('module', $filters['module']),
            );

        /*
         * ⚠️ Bounds are parsed leniently — an unparseable date is dropped
         * rather than fatal, the same rule every other listing follows. A
         * hand-edited URL must not 500 the screen somebody opened *because*
         * something was already failing.
         */
        $query->when(
            $this->date($filters['from'] ?? null),
            fn ($query, $from) => $query->where('created_at', '>=', $from->startOfDay()),
        )->when(
            $this->date($filters['until'] ?? null),
            fn ($query, $until) => $query->where('created_at', '<=', $until->endOfDay()),
        );

        // ⚠️ Newest first: a log is read from the end.
        return $this->applySort($query, $sort, self::SORTABLE, 'created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * The modules that actually appear in the table.
     *
     * ⚠️ Derived from the rows rather than listed from the registry, because a
     * filter offering options that return nothing wastes the reader's time.
     *
     * @return list<array{value: string, label: string}>
     */
    public function modules(): array
    {
        return array_values(SystemLog::query()
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->map(fn (string $module): array => [
                'value' => $module,
                'label' => $module,
            ])
            ->all());
    }

    private function date(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
