<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset;

use InvalidArgumentException;

/**
 * One clause of a query: a field, a comparison, and a value.
 *
 * Built only by `fromArray`, which refuses anything the dataset did not
 * declare. ⚠️ This is where user input stops being user input — past this
 * point every part of a condition is a value object the code chose.
 */
final class Condition
{
    /**
     * @param  mixed  $value  scalar, pair (Between), or list (IsAnyOf); null when unary
     */
    public function __construct(
        public readonly Field $field,
        public readonly Operator $operator,
        public readonly mixed $value = null,
    ) {}

    /**
     * @param  array<string, Field>  $allowed  fields the user may filter on, keyed by key
     * @param  array{field?: mixed, operator?: mixed, value?: mixed}  $input
     */
    public static function fromArray(array $input, array $allowed): self
    {
        $key = is_string($input['field'] ?? null) ? $input['field'] : '';
        $field = $allowed[$key] ?? throw new InvalidArgumentException(
            "Field [{$key}] cannot be filtered on this dataset.",
        );

        if (! $field->filterable) {
            throw new InvalidArgumentException("Field [{$key}] is not filterable.");
        }

        $operator = Operator::tryFrom(is_string($input['operator'] ?? null) ? $input['operator'] : '')
            ?? throw new InvalidArgumentException('Unknown operator.');

        // ⚠️ The operator must belong to the field's *type*, not merely exist.
        // Without this, `is_true` on a date column would reach the builder and
        // compare against a boolean the column can never hold.
        if (! in_array($operator, $field->type->operators(), true)) {
            throw new InvalidArgumentException(
                "Operator [{$operator->value}] cannot be used on field [{$key}].",
            );
        }

        return new self($field, $operator, self::coerce($operator, $input['value'] ?? null));
    }

    private static function coerce(Operator $operator, mixed $value): mixed
    {
        if ($operator->isUnary()) {
            return null;
        }

        if ($operator->isList()) {
            $list = is_array($value) ? array_values($value) : [$value];

            if ($list === []) {
                throw new InvalidArgumentException('This operator needs at least one value.');
            }

            return $list;
        }

        if ($operator->isRange()) {
            if (! is_array($value) || count($value) !== 2) {
                throw new InvalidArgumentException('A range needs exactly two values.');
            }

            return array_values($value);
        }

        if ($value === null || $value === '' || is_array($value)) {
            throw new InvalidArgumentException('This operator needs a value.');
        }

        return $value;
    }

    /** @return array{field: string, operator: string, value: mixed} */
    public function toArray(): array
    {
        return [
            'field' => $this->field->key,
            'operator' => $this->operator->value,
            'value' => $this->value,
        ];
    }
}
