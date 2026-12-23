<?php

declare(strict_types=1);

namespace App\Modules\Log\Services;

use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Models\SystemLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an `info` row whenever any model is created, updated or deleted.
 *
 * ⚠️ **Registered globally rather than model by model.** The request was that
 * every pattern in the code is logged; a list of observed models is a list
 * somebody has to remember to extend, and the module added next month would be
 * the one silently missing from the log. `Model::observe()` on the base class
 * reaches everything, including models that do not exist yet.
 *
 * ⚠️ `SystemLog` itself is skipped, or writing a row is a change, which writes
 * a row, which is a change. The recursion is immediate and fatal.
 */
final class RecordsDataChanges
{
    public function __construct(private readonly SystemLogger $logger) {}

    public function created(Model $model): void
    {
        $this->record($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->record($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted');
    }

    private function record(Model $model, string $action): void
    {
        if ($model instanceof SystemLog) {
            return;
        }

        /*
         * ⚠️ Asked before the diff is built, not after. Assembling changed
         * attributes on every write is the expensive half of this observer, and
         * on production — where `info` is not recorded — it would be pure waste
         * on every single query.
         */
        if (! $this->logger->records(LogLevel::Info)) {
            return;
        }

        $this->logger->info(
            LogEvent::DataChanged,
            sprintf('%s %s', class_basename($model), $action),
            [
                'model' => $model::class,
                'id' => $model->getKey(),
                ...($action === 'updated' ? ['changed' => $this->changed($model)] : []),
            ],
        );
    }

    /**
     * Which fields differed, without their values.
     *
     * ⚠️ **Names only.** The values are what makes this a privacy problem: a
     * national ID number, an email, a hashed password would each be
     * copied into a table read by anyone holding `log.view`, and would outlive
     * the record they came from. What an administrator needs from this screen
     * is *that* a field changed and when — the value is in the record itself.
     *
     * @return list<string>
     */
    private function changed(Model $model): array
    {
        return array_values(array_diff(
            array_keys($model->getDirty()),
            ['updated_at', 'created_at'],
        ));
    }
}
