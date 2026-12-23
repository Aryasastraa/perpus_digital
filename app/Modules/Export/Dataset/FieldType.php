<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset;

/**
 * What a field holds, and therefore which operators it may be filtered with.
 *
 * ⚠️ The operator list is derived from the type rather than chosen per field.
 * A field that could name its own operators would eventually name one the query
 * builder cannot honour, and the mismatch would only show up as a wrong export.
 */
enum FieldType: string
{
    case String = 'string';
    case Number = 'number';
    case Date = 'date';
    case Bool = 'bool';
    case Enum = 'enum';
    case Relation = 'relation';

    /** @return list<Operator> */
    public function operators(): array
    {
        return match ($this) {
            self::String => [
                Operator::Is, Operator::IsNot, Operator::Contains,
                Operator::IsEmpty, Operator::IsNotEmpty,
            ],
            self::Number => [
                Operator::Eq, Operator::Ne, Operator::Gt, Operator::Gte,
                Operator::Lt, Operator::Lte, Operator::Between,
            ],
            self::Date => [
                Operator::On, Operator::Before, Operator::After,
                Operator::Between, Operator::InLastDays, Operator::IsEmpty,
            ],
            self::Bool => [Operator::IsTrue, Operator::IsFalse],
            self::Enum, self::Relation => [
                Operator::Is, Operator::IsNot, Operator::IsAnyOf,
            ],
        };
    }

    /**
     * Whether values for this type come from a fixed list the server supplies.
     *
     * ⚠️ These are the types whose values are never typed by the user,
     * which is also what lets their options be filtered by what the user may see.
     */
    public function hasOptions(): bool
    {
        return $this === self::Enum || $this === self::Relation;
    }
}
