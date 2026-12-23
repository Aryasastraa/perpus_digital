<?php

declare(strict_types=1);

namespace App\Modules\Export\Services;

use App\Modules\Export\Dataset\Condition;
use App\Modules\Export\Dataset\Operator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns validated conditions into `where` clauses.
 *
 * ⚠️ Every clause is bound, and the only column name that can appear is one a
 * `Field` declared. There is no path from a request to a raw fragment: the
 * operator is an enum case, the column comes from the field, and the value is
 * always a binding.
 */
final class ConditionApplier
{
    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @param  list<Condition>  $conditions
     */
    public function apply(Builder $query, array $conditions): void
    {
        foreach ($conditions as $condition) {
            // A field may own its filtering when the value is not a plain
            // column — a derived number, or a filter that spans a relation.
            if ($condition->field->apply !== null) {
                ($condition->field->apply)($query, $condition);

                continue;
            }

            $this->applyToColumn($query, $condition);
        }
    }

    /** @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query */
    private function applyToColumn(Builder $query, Condition $condition): void
    {
        $column = $query->qualifyColumn($condition->field->column ?? $condition->field->key);
        $value = $condition->value;

        match ($condition->operator) {
            Operator::Is, Operator::Eq, Operator::On => $query->where($column, '=', $value),
            Operator::IsNot, Operator::Ne => $query->where(function (Builder $q) use ($column, $value): void {
                // ⚠️ NULL is not "not equal" in SQL, but it is to a person
                // reading a spreadsheet: a row with no manager is certainly not
                // the manager they excluded.
                $q->where($column, '!=', $value)->orWhereNull($column);
            }),
            Operator::Contains => $query->where($column, 'like', '%'.$this->escapeLike((string) $value).'%'),
            Operator::IsEmpty => $query->where(fn (Builder $q) => $q->whereNull($column)->orWhere($column, '')),
            Operator::IsNotEmpty => $query->whereNotNull($column)->where($column, '!=', ''),
            Operator::Gt, Operator::After => $query->where($column, '>', $value),
            Operator::Gte => $query->where($column, '>=', $value),
            Operator::Lt, Operator::Before => $query->where($column, '<', $value),
            Operator::Lte => $query->where($column, '<=', $value),
            Operator::Between => $query->whereBetween($column, [$value[0], $value[1]]),
            Operator::InLastDays => $query->where($column, '>=', now()->subDays((int) $value)),
            Operator::IsTrue => $query->where($column, true),
            Operator::IsFalse => $query->where(fn (Builder $q) => $q->where($column, false)->orWhereNull($column)),
            Operator::IsAnyOf => $query->whereIn($column, (array) $value),
        };
    }

    /**
     * ⚠️ `%` and `_` are wildcards inside LIKE. Unescaped, a search for "100%"
     * quietly matches everything starting with "100" — not a security hole, but
     * a wrong export, which is worse here because nobody would notice.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
