<?php

declare(strict_types=1);

namespace App\Modules\Role\Services;

use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\WidgetRegistry;
use App\Core\Database\AppliesSorting;
use App\Core\Database\SortRequest;
use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Permission;
use App\Core\Permission\Role;
use App\Modules\Role\Exceptions\RoleNotEditable;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creating and editing roles — "a new role without a deploy".
 *
 * Two rules are enforced here rather than in the controller, because they
 * must hold no matter which entry point reaches them:
 *
 *  1. System roles (super-admin) cannot be edited or deleted at all.
 *  2. Nobody may put a permission on a role that they do not hold
 *     themselves — otherwise `role.update` is quietly every permission.
 */
final class RoleService
{
    use AppliesSorting;

    public function __construct(
        private readonly ModuleRegistry $registry,
        private readonly WidgetRegistry $widgets,
    ) {}

    /** @var array<string, string> */
    public const SORTABLE = [
        'name' => 'name',
        'description' => 'description',
        'users' => 'users_count',
    ];

    /**
     * The listing.
     *
     * ⚠️ **Paginated like every other listing**, though roles are few. A screen
     * that renders the whole collection has no search, no sorting and no page
     * size, and grows without limit.
     *
     * ⚠️ `users_count` is sortable because it is the question this screen is
     * usually opened with: which roles are actually in use, and which were made
     * once and forgotten.
     *
     * @param  array{search?: string|null}  $filters
     * @return LengthAwarePaginator<int, Role>
     */
    public function paginate(
        array $filters = [],
        int $perPage = 10,
        ?SortRequest $sort = null,
    ): LengthAwarePaginator {
        $query = Role::query()
            ->with('permissions:id,name,module,label')
            ->withCount('users')
            ->search($filters['search'] ?? null);

        return $this->applySort($query, $sort, self::SORTABLE, 'name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Role>
     */
    public function all(): Collection
    {
        /** @var Collection<int, Role> */
        return Role::query()
            ->with('permissions:id,name,module,label')
            ->withCount('users')
            ->orderBy('name')
            ->get();
    }

    /**
     * Every permission that exists, grouped the way the role builder shows it:
     * by module group, then by the sidebar page that owns it.
     *
     * ⚠️ **Read against the sidebar.** An admin looks up the page they mean and
     * ticks what sits under it. Modules with no page of their own therefore have
     * their permissions folded into the page that uses them — see
     * `Module::permissionsUnder()`.
     *
     * ⚠️ This moves **where a permission is shown**, never its name. The
     * database is untouched and existing roles keep working.
     *
     * Built from the registry rather than from the permissions table, so a
     * module that has not been synced yet is visibly missing instead of
     * silently absent.
     *
     * @return list<array<string, mixed>>
     */
    public function permissionMatrix(): array
    {
        $owned = $this->permissionsByOwner();

        $matrix = $this->registry->grouped()
            ->map(fn (SupportCollection $modules, string $group): array => [
                'group' => $group,
                'modules' => $modules
                    /*
                     * ⚠️ A module is drawn when it has permissions **of its own
                     * or borrowed**. `Auth` has neither and disappears. A module that hands
                     * its permissions elsewhere is dropped here so it cannot
                     * also appear under its own name.
                     */
                    ->filter(fn (Module $module): bool => $module->permissionsUnder() === null
                        && ($owned[$module->key()] ?? []) !== [])
                    ->map(fn (Module $module): array => [
                        'key' => $module->key(),
                        'name' => $module->name(),
                        'description' => $module->description(),
                        'permissions' => $owned[$module->key()] ?? [],
                    ])
                    ->values()
                    ->all(),
            ])
            ->reject(fn (array $group): bool => $group['modules'] === [])
            ->values()
            ->all();

        // Groups follow their most important module, so the ordering the
        // builder shows is the one modules asked for via order(). Sorted on
        // the plain array so what comes back stays a list.
        usort(
            $matrix,
            fn (array $a, array $b): int => $this->lowestOrderIn($a['group'])
                <=> $this->lowestOrderIn($b['group']),
        );

        return $matrix;
    }

    /**
     * Every permission, keyed by the module whose card it is drawn on.
     *
     * ⚠️ A module's own permissions come first, then the borrowed ones grouped
     * behind the name of the module they came from. Interleaving them would put
     * a borrowed checkbox between the page's own with nothing saying it is a
     * different thing.
     *
     * ⚠️ Follows `permissionsUnder()` one hop only. A chain would make the
     * ownership of a checkbox depend on reading several files, which is the
     * problem this exists to remove.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function permissionsByOwner(): array
    {
        $owned = [];
        $borrowed = [];

        foreach ($this->registry->all() as $module) {
            if ($module->abilities() === []) {
                continue;
            }

            $entries = collect($module->abilities())
                ->map(fn (string $label, string $ability): array => [
                    'name' => $module->permission($ability),
                    'label' => $label,
                ])
                ->values()
                ->all();

            $under = $module->permissionsUnder();

            if ($under === null) {
                $owned[$module->key()] = $entries;

                continue;
            }

            /*
             * ⚠️ Labelled with the module it came from, so a borrowed group
             * reads as its own section rather than as more of the page's own
             * checkboxes.
             */
            $borrowed[$under][] = [
                'section' => $module->name(),
                'permissions' => $entries,
            ];
        }

        foreach ($borrowed as $key => $sections) {
            foreach ($sections as $section) {
                foreach ($section['permissions'] as $entry) {
                    $owned[$key][] = $entry + ['section' => $section['section']];
                }
            }
        }

        return $this->withViewPermissions($owned);
    }

    /**
     * ⚠️ A widget's permission is declared by the module that owns the data, but
     * it is ticked on the Dashboard card: that is where an admin decides what a
     * role sees there, and a dozen checkboxes spread over a dozen cards cannot
     * be read as one decision. Derived from the registry, so a new widget lands
     * on its card without this file changing.
     *
     * @param  array<string, array<int, array<string, mixed>>>  $owned
     * @return array<string, list<array<string, mixed>>>
     */
    private function withViewPermissions(array $owned): array
    {
        $cards = [
            'dashboard' => $this->widgets->all()
                ->sortBy(fn (DashboardWidget $widget): int => $widget->order())
                ->map(fn (DashboardWidget $widget): array => [$widget->permission(), $widget->title()]),
        ];

        $moved = [];

        foreach ($cards as $card => $entries) {
            foreach ($entries as [$permission, $label]) {
                $moved[$card][$permission][] = $label;
            }
        }

        $claimed = $moved === [] ? [] : array_merge(...array_map('array_keys', array_values($moved)));

        foreach ($owned as $key => $entries) {
            $owned[$key] = array_values(array_filter(
                $entries,
                fn (array $entry): bool => ! in_array($entry['name'], $claimed, strict: true),
            ));
        }

        foreach ($moved as $card => $permissions) {
            foreach ($permissions as $permission => $labels) {
                $owned[$card][] = [
                    'name' => $permission,
                    'label' => implode(', ', array_unique($labels)),
                    'section' => 'What appears on it',
                ];
            }
        }

        return $owned;
    }

    /**
     * The `order()` of the most prominent module in a group.
     */
    private function lowestOrderIn(string $group): int
    {
        return $this->registry->all()
            ->filter(fn (Module $module): bool => $module->group() === $group)
            ->min(fn (Module $module): int => $module->order()) ?? 100;
    }

    /**
     * @param  array<string, mixed>  $data  Validated by StoreRoleRequest.
     */
    public function create(array $data, Authorizable $actor): Role
    {
        return DB::transaction(function () use ($data, $actor): Role {
            $role = Role::query()->create([
                'name' => $data['name'],
                'guard_name' => 'web',
                'description' => $data['description'] ?? null,

                // Only the seeder makes system roles. Nothing the UI creates
                // is ever un-editable, or admins could lock themselves out.
                'is_system' => false,
            ]);

            $this->syncPermissions($role, $data['permissions'] ?? [], $actor);

            return $role;
        });
    }

    /**
     * @param  array<string, mixed>  $data  Validated by UpdateRoleRequest.
     *
     * @throws RoleNotEditable
     */
    public function update(Role $role, array $data, Authorizable $actor): Role
    {
        $this->ensureEditable($role);

        return DB::transaction(function () use ($role, $data, $actor): Role {
            $role->update(array_filter(
                [
                    'name' => $data['name'] ?? null,
                    'description' => $data['description'] ?? null,
                ],
                fn ($value): bool => $value !== null,
            ));

            if (array_key_exists('permissions', $data)) {
                $this->syncPermissions($role, $data['permissions'], $actor);
            }

            return $role->load('permissions:id,name,module,label');
        });
    }

    /**
     * @throws RoleNotEditable
     */
    public function delete(Role $role): void
    {
        $this->ensureEditable($role);

        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Replace a role's permissions, refusing any the actor does not hold.
     *
     * @param  array<mixed>  $permissions  Permission names, as validated.
     */
    private function syncPermissions(Role $role, array $permissions, Authorizable $actor): void
    {
        $names = array_values(array_map(strval(...), $permissions));

        $beyond = array_values(array_filter(
            $names,
            fn (string $permission): bool => ! $actor->can($permission),
        ));

        if ($beyond !== []) {
            throw RoleNotEditable::wouldEscalate($beyond);
        }

        // Only permissions some module still declares. A stale row left in
        // the table by a removed module must not be grantable.
        $declared = Permission::query()
            ->whereIn('name', $names)
            ->whereIn('name', $this->registry->permissions())
            ->pluck('name')
            ->all();

        $role->syncPermissions($declared);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @throws RoleNotEditable
     */
    private function ensureEditable(Role $role): void
    {
        if ($role->is_system) {
            throw RoleNotEditable::system($role);
        }
    }
}
