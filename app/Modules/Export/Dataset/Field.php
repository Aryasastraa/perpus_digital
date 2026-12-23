<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset;

use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One column a dataset can put in a spreadsheet, and optionally filter on.
 *
 * ⚠️ `resolve` receives the **model**, never a fragment of SQL. Nothing the
 * user sends reaches the query builder except through `apply`, and even then
 * only after the field has been found by key in the dataset's own list — which
 * is what makes the whitelist in §5 real rather than aspirational.
 */
final class Field
{
    /**
     * ⚠️ `$resolve` and `$apply` are declared as bare `Closure`, not with a
     * parameter type. A dataset's resolvers take the model that dataset's own
     * `query()` returns — `User`, `SystemLog` — and
     * a single signature here could only be `Model`, which would force every
     * one of them to accept any model and re-narrow it by hand. The binding is
     * enforced by construction instead: nothing but a dataset builds a `Field`,
     * and nothing but its own rows are ever passed to one.
     *
     * @param  Closure  $resolve  value for one row, given that dataset's model
     * @param  ?Closure  $apply  custom filtering; null uses `$column`
     * @param  ?string  $column  database column, when it differs from the key
     * @param  ?string  $permission  extra permission required to see this field at all
     * @param  ?Closure  $options  for Enum/Relation: given the User, returns
     *                             list<array{value: string, label: string}>
     * @param  list<string>  $with  relations to eager-load when this column is written
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $group,
        public readonly FieldType $type,
        public readonly Closure $resolve,
        public readonly bool $filterable = true,
        public readonly ?Closure $apply = null,
        public readonly ?string $column = null,
        public readonly ?string $permission = null,
        public readonly ?Closure $options = null,
        public readonly bool $multiline = false,
        public readonly array $with = [],
    ) {}

    public function value(Model $record): mixed
    {
        return ($this->resolve)($record);
    }

    /**
     * The same field, filtered against another table's column.
     *
     * ⚠️ Used by fields that display through a relation — a post's author,
     * say. The point is that the *operator* still goes through
     * `ConditionApplier`: a relation hop must not quietly become "is any of"
     * when the user asked for "is not".
     */
    public function on(string $column): self
    {
        return new self(
            key: $this->key,
            label: $this->label,
            group: $this->group,
            type: $this->type,
            resolve: $this->resolve,
            filterable: $this->filterable,
            column: $column,
            permission: $this->permission,
            options: $this->options,
            multiline: $this->multiline,
            with: $this->with,
        );
    }

    /**
     * The values this field may be filtered by, for one user.
     *
     * ⚠️ The user is passed in rather than read from `auth()`. A field whose
     * option list narrows by permission reached for `auth()->user()` and got null on any
     * path that resolves the controller directly, which is a fatal error where
     * it should have been a filtered list. Ambient state is not an argument.
     *
     * @return list<array{value: string, label: string}>
     */
    public function options(User $user): array
    {
        /** @var list<array{value: string, label: string}> */
        return $this->options === null ? [] : ($this->options)($user);
    }

    /**
     * @return array{key: string, label: string, group: string, type: string, filterable: bool, multiline: bool, operators: list<array{value: string, label: string}>, hasOptions: bool}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'group' => $this->group,
            'type' => $this->type->value,
            'filterable' => $this->filterable,
            'multiline' => $this->multiline,
            'hasOptions' => $this->type->hasOptions(),
            'operators' => array_map(
                fn (Operator $o): array => ['value' => $o->value, 'label' => $o->label()],
                $this->type->operators(),
            ),
        ];
    }
}
