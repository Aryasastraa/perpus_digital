<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset;

use App\Modules\Export\Services\ConditionApplier;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filtering on a column that lives on a related table.
 *
 * ⚠️ Delegates the comparison itself to `ConditionApplier` rather than writing
 * `whereIn` inline. Two datasets had already written their own version of this
 * before it was extracted, and both had silently reduced every operator to "is
 * any of" — so "role is not Admin" would have exported the opposite of
 * what it said.
 */
final class RelationFilter
{
    /**
     * Filter through a relation that yields **one** row — a belongsTo.
     *
     * @return Closure(Builder<covariant \Illuminate\Database\Eloquent\Model>, Condition): void
     */
    public static function through(string $relation, string $column): Closure
    {
        return function (Builder $query, Condition $condition) use ($relation, $column): void {
            $query->whereHas($relation, function (Builder $related) use ($condition, $column): void {
                app(ConditionApplier::class)->apply($related, [
                    new Condition($condition->field->on($column), $condition->operator, $condition->value),
                ]);
            });
        };
    }

    /**
     * Filter through a relation that yields **many** rows — a hasMany.
     *
     * ⚠️ Not the same as `through`, and the difference is the whole reason this
     * exists. A user has several roles, so "role is not Admin" cannot
     * mean "some role is not Admin" — everyone with two roles would match,
     * including the admins. A negative on a to-many relation has to mean *no*
     * row matches, which is `whereDoesntHave` around the **positive** form.
     *
     * ⚠️ Emptiness flips the same way: "has no roles" is
     * `whereDoesntHave` on the relation itself, not a NULL test on a column
     * that lives in another table.
     */
    public static function throughMany(string $relation, string $column): Closure
    {
        return function (Builder $query, Condition $condition) use ($relation, $column): void {
            $negated = match ($condition->operator) {
                Operator::IsNot => Operator::Is,
                Operator::Ne => Operator::Eq,
                Operator::IsEmpty => null,
                default => null,
            };

            // "is empty" on a to-many is "has no rows at all".
            if ($condition->operator === Operator::IsEmpty) {
                $query->whereDoesntHave($relation);

                return;
            }

            if ($condition->operator === Operator::IsNotEmpty) {
                $query->whereHas($relation);

                return;
            }

            $inner = fn (Builder $related) => app(ConditionApplier::class)->apply($related, [
                new Condition(
                    $condition->field->on($column),
                    $negated ?? $condition->operator,
                    $condition->value,
                ),
            ]);

            if ($negated !== null) {
                $query->whereDoesntHave($relation, $inner);

                return;
            }

            $query->whereHas($relation, $inner);
        };
    }
}
