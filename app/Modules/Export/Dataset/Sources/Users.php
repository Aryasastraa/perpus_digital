<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset\Sources;

use App\Core\Permission\Role;
use App\Models\User;
use App\Modules\Export\Dataset\Dataset;
use App\Modules\Export\Dataset\Field;
use App\Modules\Export\Dataset\FieldType;
use App\Modules\Export\Dataset\RelationFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * User accounts — the reference dataset. Copy this file to add an export.
 *
 * What to copy, in order:
 *
 *  1. `key()` / `label()` / `group()` — how it appears in the dropdown.
 *  2. `permissions()` — the module's own `view` permission, never a new one.
 *  3. `query()` — start from whatever narrows rows to what the viewer may see.
 *  4. `fields()` — one `Field` per column. The `FieldType` decides both how the
 *     column is filtered and which operators are offered.
 *  5. `with()` — relations that `resolve` closures traverse, so a 20,000-row
 *     export is not 20,000 queries.
 */
final class Users extends Dataset
{
    public function key(): string
    {
        return 'users';
    }

    public function label(): string
    {
        return 'Users';
    }

    public function group(): string
    {
        return 'System';
    }

    public function permissions(): array
    {
        return ['user.view'];
    }

    public function query(User $user): Builder
    {
        return User::query();
    }

    public function with(): array
    {
        return ['roles'];
    }

    public function fields(): array
    {
        return [
            new Field(
                key: 'name',
                label: 'Name',
                group: 'Account',
                type: FieldType::String,
                resolve: fn (User $u): string => $u->name,
            ),
            new Field(
                key: 'email',
                label: 'Email',
                group: 'Account',
                type: FieldType::String,
                resolve: fn (User $u): string => $u->email,
            ),

            /*
             * ⚠️ A to-many relation, so it filters through `throughMany`: "role
             * is not Admin" must mean *no* role is Admin, not that *some* role
             * is something else.
             */
            new Field(
                key: 'roles',
                label: 'Roles',
                group: 'Account',
                type: FieldType::Relation,
                resolve: fn (User $u): array => $u->roles->pluck('name')->all(),
                apply: RelationFilter::throughMany('roles', 'name'),
                options: fn (User $viewer): array => Role::query()
                    ->orderBy('name')
                    ->pluck('name')
                    ->map(fn (string $name): array => ['value' => $name, 'label' => $name])
                    ->all(),
                with: ['roles'],
            ),
            new Field(
                key: 'must_change_password',
                label: 'Password change pending',
                group: 'Account',
                type: FieldType::Bool,
                column: 'should_change_password',
                resolve: fn (User $u): bool => $u->should_change_password,
            ),
            new Field(
                key: 'last_login_at',
                label: 'Last sign-in',
                group: 'Activity',
                type: FieldType::Date,
                resolve: fn (User $u) => $u->last_login_at,
            ),
            new Field(
                key: 'created_at',
                label: 'Created',
                group: 'Activity',
                type: FieldType::Date,
                resolve: fn (User $u) => $u->created_at,
            ),
        ];
    }
}
