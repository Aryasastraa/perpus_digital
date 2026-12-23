<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset;

/**
 * The comparisons a condition may make.
 *
 * ⚠️ A closed enum, and that is the whole security model of §4: the only
 * comparison that can reach the query builder is one named here. Nothing the
 * user sends is ever interpolated into SQL — an unknown operator fails to
 * resolve and the request is rejected before any query is built.
 */
enum Operator: string
{
    case Is = 'is';
    case IsNot = 'is_not';
    case Contains = 'contains';
    case IsEmpty = 'is_empty';
    case IsNotEmpty = 'is_not_empty';

    case Eq = 'eq';
    case Ne = 'ne';
    case Gt = 'gt';
    case Gte = 'gte';
    case Lt = 'lt';
    case Lte = 'lte';
    case Between = 'between';

    case On = 'on';
    case Before = 'before';
    case After = 'after';
    case InLastDays = 'in_last_days';

    case IsTrue = 'is_true';
    case IsFalse = 'is_false';

    case IsAnyOf = 'is_any_of';

    public function label(): string
    {
        return match ($this) {
            self::Is => 'is',
            self::IsNot => 'is not',
            self::Contains => 'contains',
            self::IsEmpty => 'is empty',
            self::IsNotEmpty => 'is not empty',
            self::Eq => '=',
            self::Ne => '≠',
            self::Gt => '>',
            self::Gte => '≥',
            self::Lt => '<',
            self::Lte => '≤',
            self::Between => 'between',
            self::On => 'on',
            self::Before => 'before',
            self::After => 'after',
            self::InLastDays => 'in the last N days',
            self::IsTrue => 'is true',
            self::IsFalse => 'is false',
            self::IsAnyOf => 'is any of',
        };
    }

    /** Operators that carry no value at all. */
    public function isUnary(): bool
    {
        return in_array($this, [
            self::IsEmpty, self::IsNotEmpty, self::IsTrue, self::IsFalse,
        ], true);
    }

    /** Operators whose value is a pair. */
    public function isRange(): bool
    {
        return $this === self::Between;
    }

    /** Operators whose value is a list. */
    public function isList(): bool
    {
        return $this === self::IsAnyOf;
    }
}
