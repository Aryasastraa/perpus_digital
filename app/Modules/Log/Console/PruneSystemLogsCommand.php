<?php

declare(strict_types=1);

namespace App\Modules\Log\Console;

use App\Modules\Log\Models\SystemLog;
use App\Modules\Settings\Services\SystemSettings;
use App\Modules\Settings\SettingKey;
use Illuminate\Console\Command;

/**
 * Drops log rows past their retention window.
 *
 * ⚠️ **The only way rows leave this table.** There is no delete button on the
 * screen and no soft delete on the model: a log an administrator can clear is a
 * log that can be cleared by whoever needed it cleared.
 */
final class PruneSystemLogsCommand extends Command
{
    protected $signature = 'system-log:prune {--days= : Override the configured retention}';

    protected $description = 'Delete system log rows older than the retention window';

    public function handle(): int
    {
        /*
         * ⚠️ The flag wins, then the saved setting, then config. `--days` is
         * what somebody types for one run; the setting is the standing answer
         * they chose in Settings; config is the default a fresh install keeps.
         */
        $days = (int) ($this->option('days') ?? app(SystemSettings::class)->integer(
            SettingKey::LogRetentionDays->value,
            (int) config('system-log.retention_days', 90),
        ));

        if ($days < 1) {
            $this->error('Retention must be at least one day.');

            return self::FAILURE;
        }

        /*
         * ⚠️ Chunked, not one `delete()`. On a table this size a single
         * statement locks rows for long enough to block the writes still coming
         * in — and the writes still coming in include the log of whatever is
         * failing because of the lock.
         */
        $cutoff = now()->subDays($days);
        $deleted = 0;

        do {
            /*
             * ⚠️ Ids are selected first, then deleted by key. `delete()` with a
             * `limit()` compiles to `DELETE ... LIMIT`, which MySQL rejects
             * outright on a multi-table grammar and which no driver guarantees
             * — so the chunking that protects production would be the thing
             * that fails there.
             */
            $ids = SystemLog::query()
                ->where('created_at', '<', $cutoff)
                ->orderBy('id')
                ->limit(1000)
                ->pluck('id');

            $batch = $ids->isEmpty()
                ? 0
                : SystemLog::query()->whereIn('id', $ids)->delete();

            $deleted += $batch;
        } while ($batch > 0);

        $this->info("Pruned {$deleted} log rows older than {$days} days.");

        return self::SUCCESS;
    }
}
