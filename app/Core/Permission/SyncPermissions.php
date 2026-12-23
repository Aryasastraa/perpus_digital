<?php

declare(strict_types=1);

namespace App\Core\Permission;

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reconciles the permissions table with what the modules declare in code.
 *
 * Code is the source of truth: a permission exists if and only if some
 * module declares it. Roles remain database-owned and are never touched
 * here beyond losing pivot rows for permissions that no longer exist —
 * with one deliberate exception, `super-admin`, which is defined as holding
 * everything and so must be re-granted here. See grantToSuperAdmin().
 */
final readonly class SyncPermissions
{
    public function __construct(
        private ModuleRegistry $registry,
    ) {}

    /**
     * @param  bool  $prune  Delete permissions no longer declared by any module.
     * @return SyncResult What changed, so callers can report it.
     */
    public function __invoke(string $guard = 'web', bool $prune = false): SyncResult
    {
        $declared = $this->declared();

        $result = DB::transaction(function () use ($declared, $guard, $prune): SyncResult {
            $existing = Permission::query()
                ->where('guard_name', $guard)
                ->pluck('name')
                ->all();

            $created = $this->create(
                array_values(array_diff(array_keys($declared), $existing)),
                $declared,
                $guard,
            );
            $updated = $this->backfillMetadata($declared, $guard);

            $stale = array_values(array_diff($existing, array_keys($declared)));
            $pruned = $prune ? $this->prune($stale, $guard) : [];

            $granted = $this->grantToSuperAdmin(array_keys($declared), $guard);

            return new SyncResult(
                created: $created,
                updated: $updated,
                stale: $stale,
                pruned: $pruned,
                granted: $granted,
            );
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $result;
    }

    /**
     * Every declared permission with the metadata its module gives it.
     *
     * @return array<string, array{module: string, label: string}>
     */
    private function declared(): array
    {
        $declared = [];

        foreach ($this->registry->all() as $module) {
            foreach ($module->abilities() as $ability => $label) {
                $declared[$module->permission($ability)] = [
                    'module' => $module->key(),
                    'label' => $label,
                ];
            }
        }

        return $declared;
    }

    /**
     * @param  list<string>  $names
     * @param  array<string, array{module: string, label: string}>  $declared
     * @return list<string>
     */
    private function create(array $names, array $declared, string $guard): array
    {
        foreach ($names as $name) {
            Permission::query()->create([
                'name' => $name,
                'guard_name' => $guard,
                'module' => $declared[$name]['module'],
                'label' => $declared[$name]['label'],
            ]);
        }

        return $names;
    }

    /**
     * Keep module/label columns in sync when a module renames a label.
     *
     * @param  array<string, array{module: string, label: string}>  $declared
     * @return list<string>
     */
    private function backfillMetadata(array $declared, string $guard): array
    {
        $updated = [];

        $permissions = Permission::query()
            ->where('guard_name', $guard)
            ->whereIn('name', array_keys($declared))
            ->get();

        foreach ($permissions as $permission) {
            $meta = $declared[$permission->name];

            if ($permission->module === $meta['module'] && $permission->label === $meta['label']) {
                continue;
            }

            $permission->update($meta);
            $updated[] = $permission->name;
        }

        return $updated;
    }

    /**
     * Give super-admin every declared permission.
     *
     * The one role the database does not own. RoleSeeder grants it everything
     * explicitly — rather than a Gate::before bypass — so the role builder can
     * show what it holds. But the seeder runs once, at setup, while this runs
     * every time a module is added. Without this step the promise quietly
     * lapsed with each new module: the permission existed, super-admin did not
     * hold it, and the module vanished from the sidebar.
     *
     * Only super-admin is touched. Ordinary roles stay database-owned, which
     * is the whole point of the role builder.
     *
     * @param  list<string>  $declared
     * @return list<string> Permissions this run added to the role.
     */
    private function grantToSuperAdmin(array $declared, string $guard): array
    {
        $role = Role::query()
            ->where('name', 'super-admin')
            ->where('guard_name', $guard)
            ->first();

        // Nothing to do before RoleSeeder has run.
        if ($role === null) {
            return [];
        }

        $missing = array_values(array_diff($declared, $role->permissions()->pluck('name')->all()));

        if ($missing === []) {
            return [];
        }

        // syncPermissions, not givePermissionTo: a permission that was pruned
        // should leave the role too, so "everything declared" stays exact.
        $role->syncPermissions($declared);

        return $missing;
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function prune(array $names, string $guard): array
    {
        if ($names === []) {
            return [];
        }

        Permission::query()
            ->where('guard_name', $guard)
            ->whereIn('name', $names)
            ->delete();

        return $names;
    }
}
