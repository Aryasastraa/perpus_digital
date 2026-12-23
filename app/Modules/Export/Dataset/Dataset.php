<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * One source of rows that can be exported.
 *
 * A dataset is **code**, deliberately: it decides which table is reachable,
 * which columns exist, and which permission guards them. What a person then
 * asks *of* it — columns and conditions — is chosen on the screen and never
 * stored.
 *
 * ⚠️ `query()` must start from whatever narrows rows to what the user may see
 * (a scope, a `where` on ownership). An export is the most complete disclosure
 * a system produces, and a dataset that forgets is not a bug that shows up on
 * screen.
 *
 * To add one, copy `Sources/Users.php`; it is discovered, not registered.
 */
abstract class Dataset
{
    abstract public function key(): string;

    abstract public function label(): string;

    /** Heading in the dataset dropdown — mirrors the owning module's group. */
    abstract public function group(): string;

    /**
     * Permissions that grant access, ORed.
     *
     * ⚠️ Owned by the module the data belongs to, never invented here. A dataset
     * naming more than one must also narrow its rows by which of them the user
     * actually holds.
     *
     * @return list<string>
     */
    abstract public function permissions(): array;

    /** @return Builder<covariant \Illuminate\Database\Eloquent\Model> */
    abstract public function query(User $user): Builder;

    /**
     * Columns this dataset owns — the only ones it can show and filter on.
     *
     * @return list<Field>
     */
    abstract public function fields(): array;

    /**
     * Relations to eager-load so that resolving fields does not query per row.
     *
     * @return list<string>
     */
    public function with(): array
    {
        return [];
    }

    /**
     * Whether this dataset is available at all right now.
     *
     * ⚠️ Separate from permission: a dataset can hide itself when its feature is
     * switched off, the same way a module hides its sidebar entry — a screen
     * that can only ever be empty is a dead end.
     */
    public function enabled(): bool
    {
        return true;
    }

    public function allowedTo(User $user): bool
    {
        return $this->enabled() && collect($this->permissions())
            ->contains(fn (string $permission): bool => $user->can($permission));
    }

    /**
     * Fields this user may see, keyed by key.
     *
     * ⚠️ Fields the user cannot see are **removed**, not disabled. A greyed-out
     * checkbox still tells you the column exists.
     *
     * @return array<string, Field>
     */
    public function fieldsFor(User $user): array
    {
        $fields = collect($this->fields())
            ->filter(fn (Field $f): bool => $f->permission === null || $user->can($f->permission))
            ->keyBy(fn (Field $f): string => $f->key);

        /** @var array<string, Field> */
        return $fields->all();
    }
}
