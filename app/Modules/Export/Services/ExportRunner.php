<?php

declare(strict_types=1);

namespace App\Modules\Export\Services;

use App\Models\User;
use App\Modules\Export\Dataset\Condition;
use App\Modules\Export\Dataset\Dataset;
use App\Modules\Export\Dataset\Field;
use App\Modules\Export\Exceptions\ExportTooLarge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs one export: narrow the rows, check the limits, hand off to a writer.
 *
 * ⚠️ Preview and download share everything up to the last step, so what the
 * screen showed is what the file contains.
 */
final class ExportRunner
{
    /** Rows a spreadsheet may hold. */
    public const MAX_ROWS = 20_000;

    /** Rows shown on screen before downloading — a check, not pagination. */
    public const PREVIEW_ROWS = 50;

    public function __construct(
        private readonly ConditionApplier $conditions,
        private readonly SpreadsheetWriter $spreadsheets,
    ) {}

    /**
     * @param  list<Condition>  $conditions
     * @param  list<Field>  $columns  columns about to be written, whose relations are loaded too
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    public function query(Dataset $dataset, User $user, array $conditions, array $columns = []): Builder
    {
        $query = $dataset->query($user);

        $this->conditions->apply($query, $conditions);

        $with = array_values(array_unique([
            ...$dataset->with(),
            ...array_merge([], ...array_map(fn (Field $f): array => $f->with, $columns)),
        ]));

        if ($with !== []) {
            $query->with($with);
        }

        return $query;
    }

    /**
     * @param  list<Condition>  $conditions
     * @param  list<Field>  $columns
     * @return array{total: int, rows: list<array<string, string>>, columns: list<array{key: string, label: string}>}
     */
    public function preview(Dataset $dataset, User $user, array $conditions, array $columns): array
    {
        $query = $this->query($dataset, $user, $conditions, $columns);
        $total = (clone $query)->count();

        $records = $query->limit(self::PREVIEW_ROWS)->get();

        /** @var list<array<string, string>> $rows */
        $rows = $records->map(fn ($record): array => collect($columns)
            ->mapWithKeys(fn (Field $f): array => [$f->key => $this->displayValue($f, $record)])
            ->all())->values()->all();

        return [
            'total' => $total,
            'rows' => $rows,
            'columns' => array_map(
                fn (Field $f): array => ['key' => $f->key, 'label' => $f->label],
                $columns,
            ),
        ];
    }

    /**
     * @param  list<Condition>  $conditions
     * @param  list<Field>  $columns
     */
    public function spreadsheet(Dataset $dataset, User $user, array $conditions, array $columns): Response
    {
        $query = $this->query($dataset, $user, $conditions, $columns);
        $total = (clone $query)->count();

        if ($total > self::MAX_ROWS) {
            throw ExportTooLarge::rows($total, self::MAX_ROWS);
        }

        $spreadsheet = $this->spreadsheets->write($columns, $query->cursor(), $dataset->label());
        $filename = $this->filename($dataset, 'xlsx');

        return response()->streamDownload(function () use ($spreadsheet): void {
            $this->spreadsheets->save($spreadsheet, 'php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function displayValue(Field $field, mixed $record): string
    {
        $value = $field->value($record);

        return match (true) {
            $value === null, $value === false => '',
            $value === true => 'Yes',
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            is_array($value) => implode(', ', array_map(fn ($v): string => (string) $v, $value)),
            default => (string) $value,
        };
    }

    private function filename(Dataset $dataset, string $extension): string
    {
        return Str::slug($dataset->label()).'_'.now()->format('Ymd_His').'.'.$extension;
    }
}
