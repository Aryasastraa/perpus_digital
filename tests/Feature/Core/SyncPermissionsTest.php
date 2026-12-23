<?php

declare(strict_types=1);

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Permission;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;

/**
 * A throwaway module so these tests do not depend on whichever real modules
 * happen to exist as the project grows.
 */
function fakeModule(string $key, array $abilities, string $group = 'Testing'): Module
{
    return new class($key, $abilities, $group) extends Module
    {
        public function __construct(
            private readonly string $moduleKey,
            private readonly array $moduleAbilities,
            private readonly string $moduleGroup,
        ) {}

        public function key(): string
        {
            return $this->moduleKey;
        }

        public function group(): string
        {
            return $this->moduleGroup;
        }

        public function abilities(): array
        {
            return $this->moduleAbilities;
        }
    };
}

function syncWith(Module ...$modules): SyncPermissions
{
    $registry = new ModuleRegistry;

    foreach ($modules as $module) {
        $registry->register($module);
    }

    app()->instance(ModuleRegistry::class, $registry);

    return new SyncPermissions($registry);
}

it('writes declared permissions with their owning module and label', function (): void {
    $sync = syncWith(fakeModule('billing', ['view' => 'View billing']));

    $result = $sync();

    expect($result->created)->toBe(['billing.view']);

    $permission = Permission::query()->firstWhere('name', 'billing.view');

    expect($permission->module)->toBe('billing')
        ->and($permission->label)->toBe('View billing');
});

it('is idempotent, so it is safe to run on every deploy', function (): void {
    $sync = syncWith(fakeModule('billing', ['view' => 'View billing']));

    $sync();
    $second = $sync();

    expect($second->created)->toBeEmpty()
        ->and($second->changed())->toBeFalse()
        ->and(Permission::query()->where('name', 'billing.view')->count())->toBe(1);
});

it('updates the label when a module renames one', function (): void {
    syncWith(fakeModule('billing', ['view' => 'Old label']))();

    $result = syncWith(fakeModule('billing', ['view' => 'New label']))();

    expect($result->updated)->toBe(['billing.view'])
        ->and(Permission::query()->firstWhere('name', 'billing.view')->label)->toBe('New label');
});

it('reports undeclared permissions as stale but keeps them by default', function (): void {
    syncWith(fakeModule('billing', ['view' => 'View', 'delete' => 'Delete']))();

    $result = syncWith(fakeModule('billing', ['view' => 'View']))();

    expect($result->stale)->toBe(['billing.delete'])
        ->and($result->pruned)->toBeEmpty()
        ->and(Permission::query()->where('name', 'billing.delete')->exists())->toBeTrue();
});

it('deletes stale permissions only when pruning is asked for', function (): void {
    syncWith(fakeModule('billing', ['view' => 'View', 'delete' => 'Delete']))();

    $result = syncWith(fakeModule('billing', ['view' => 'View']))(prune: true);

    expect($result->pruned)->toBe(['billing.delete'])
        ->and(Permission::query()->where('name', 'billing.delete')->exists())->toBeFalse()
        ->and(Permission::query()->where('name', 'billing.view')->exists())->toBeTrue();
});

it('never prunes a permission another module still declares', function (): void {
    $result = syncWith(
        fakeModule('billing', ['view' => 'View billing']),
        fakeModule('report', ['view' => 'View reports']),
    )(prune: true);

    expect($result->pruned)->toBeEmpty()
        ->and(Permission::query()->count())->toBe(2);
});

it('lets a module declare no permissions at all', function (): void {
    // Auth is exactly this case: signing in is not a permission.
    $result = syncWith(fakeModule('auth', []))();

    expect($result->created)->toBeEmpty()
        ->and(Permission::query()->count())->toBe(0);
});

/*
 * super-admin is the one role code owns.
 *
 * RoleSeeder grants it every permission explicitly rather than through a
 * Gate::before bypass, so the role builder can show what it holds. But the
 * seeder runs once, at setup, while syncing runs every time a module is added.
 * Without re-granting here the promise lapsed silently: the permission existed,
 * super-admin did not hold it, and the new module simply never appeared in the
 * sidebar. Nothing failed — it was just missing.
 */
describe('super-admin', function (): void {
    function superAdminRole(): Role
    {
        return Role::query()->create([
            'name' => 'super-admin',
            'guard_name' => 'web',
            'is_system' => true,
        ]);
    }

    it('grants a newly declared permission to super-admin', function (): void {
        $role = superAdminRole();

        $result = syncWith(fakeModule('billing', ['view' => 'View billing']))();

        expect($result->granted)->toBe(['billing.view'])
            ->and($role->fresh()->hasPermissionTo('billing.view'))->toBeTrue();
    });

    it('grants the permissions a second module adds later', function (): void {
        $role = superAdminRole();

        syncWith(fakeModule('billing', ['view' => 'View billing']))();

        // The regression: a module added after setup. The permission is
        // created either way; what used to be missed is the grant.
        syncWith(
            fakeModule('billing', ['view' => 'View billing']),
            fakeModule('vacancy', ['view' => 'View vacancies']),
        )();

        expect($role->fresh()->hasPermissionTo('vacancy.view'))->toBeTrue();
    });

    it('reports nothing granted when the role is already complete', function (): void {
        superAdminRole();

        $sync = syncWith(fakeModule('billing', ['view' => 'View billing']));
        $sync();

        expect($sync()->granted)->toBeEmpty()
            ->and($sync()->changed())->toBeFalse();
    });

    it('drops a pruned permission from super-admin', function (): void {
        $role = superAdminRole();

        syncWith(fakeModule('billing', ['view' => 'View billing']))();

        // "Everything declared" has to stay exact in both directions, or the
        // role builder would show a permission nothing declares any more.
        syncWith(fakeModule('billing', ['create' => 'Add billing']))(prune: true);

        expect($role->fresh()->permissions->pluck('name')->all())->toBe(['billing.create']);
    });

    it('leaves ordinary roles alone', function (): void {
        superAdminRole();

        $staff = Role::query()->create(['name' => 'staff', 'guard_name' => 'web']);

        syncWith(fakeModule('billing', ['view' => 'View billing']))();

        // Every other role is database-owned — that is the whole point of the
        // role builder. Only super-admin is defined in code.
        expect($staff->fresh()->permissions)->toBeEmpty();
    });

    it('syncs cleanly before the role exists at all', function (): void {
        $result = syncWith(fakeModule('billing', ['view' => 'View billing']))();

        // Fresh install: permissions are created, RoleSeeder has not run yet.
        expect($result->created)->toBe(['billing.view'])
            ->and($result->granted)->toBeEmpty();
    });
});

it('refuses to register two modules under the same key', function (): void {
    expect(fn () => syncWith(
        fakeModule('billing', ['view' => 'A']),
        fakeModule('billing', ['view' => 'B']),
    ))->toThrow(InvalidArgumentException::class);
});
