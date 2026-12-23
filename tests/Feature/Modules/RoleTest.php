<?php

declare(strict_types=1);

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/*
 * The Role module — "a new role without a deploy".
 *
 * Two guards matter more than the CRUD around them:
 *
 *  1. System roles cannot be edited or deleted. Without this, an admin can
 *     strip super-admin of its permissions and lock everyone out.
 *  2. Nobody can put a permission on a role that they do not hold. Without
 *     this, `role.update` silently means every permission in the system.
 */

beforeEach(function (): void {
    // Mirrors RoleSeeder. RefreshDatabase rolls seeded data back, so the
    // system role these tests defend has to be recreated here.
    app(SyncPermissions::class)();

    Role::query()->create([
        'name' => 'super-admin',
        'guard_name' => 'web',
        'description' => 'Full access to every module. Cannot be edited.',
        'is_system' => true,
    ])->syncPermissions(app(ModuleRegistry::class)->permissions());

    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function actorWith(array $permissions = []): User
{
    $role = Role::query()->create([
        'name' => 'actor-'.uniqid(),
        'guard_name' => 'web',
    ]);

    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return User::factory()->create()->assignRole($role);
}

describe('access', function (): void {
    it('denies the role list to someone without role.view', function (): void {
        $this->actingAs(actorWith())->get('/roles')->assertForbidden();
    });

    it('allows the role list to someone holding exactly role.view', function (): void {
        $this->actingAs(actorWith(['role.view']))->get('/roles')->assertSuccessful();
    });

    it('does not let role.view unlock creating or deleting', function (): void {
        $actor = actorWith(['role.view']);
        $role = Role::query()->create(['name' => 'target', 'guard_name' => 'web']);

        $this->actingAs($actor)->get('/roles/create')->assertForbidden();
        $this->actingAs($actor)->delete("/roles/{$role->id}")->assertForbidden();
    });
});

describe('system roles', function (): void {
    it('refuses to edit a system role', function (): void {
        $superAdmin = Role::query()->where('name', 'super-admin')->sole();

        // A super admin holds every permission, so nothing but the is_system
        // guard itself can be what stops this.
        $actor = User::factory()->create()->assignRole('super-admin');

        $this->actingAs($actor)
            ->put("/roles/{$superAdmin->id}", ['name' => 'hijacked'])
            ->assertSessionHasErrors('role');

        expect($superAdmin->fresh()->name)->toBe('super-admin');
    });

    it('refuses to strip a system role of its permissions', function (): void {
        $superAdmin = Role::query()->where('name', 'super-admin')->sole();
        $before = $superAdmin->permissions->count();

        $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->put("/roles/{$superAdmin->id}", ['permissions' => []])
            ->assertSessionHasErrors('role');

        expect($superAdmin->fresh()->permissions->count())->toBe($before)
            ->and($before)->toBeGreaterThan(0);
    });

    it('refuses to delete a system role', function (): void {
        $superAdmin = Role::query()->where('name', 'super-admin')->sole();

        $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->delete("/roles/{$superAdmin->id}")
            ->assertSessionHasErrors('role');

        expect(Role::query()->find($superAdmin->id))->not->toBeNull();
    });

    it('never marks a role built through the UI as a system role', function (): void {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->post('/roles', ['name' => 'ordinary', 'permissions' => []])
            ->assertSessionHasNoErrors();

        expect(Role::query()->where('name', 'ordinary')->sole()->is_system)->toBeFalse();
    });
});

describe('privilege escalation', function (): void {
    it('refuses to put a permission on a role that the actor does not hold', function (): void {
        $actor = actorWith(['role.create', 'settings.view']);

        $this->actingAs($actor)
            ->post('/roles', [
                'name' => 'too-powerful',
                'permissions' => ['settings.view', 'settings.update'],
            ])
            ->assertSessionHasErrors('permissions');

        expect(Role::query()->where('name', 'too-powerful')->exists())->toBeFalse();
    });

    it('allows exactly the permissions the actor does hold', function (): void {
        $actor = actorWith(['role.create', 'settings.view', 'settings.update']);

        $this->actingAs($actor)
            ->post('/roles', [
                'name' => 'within-reach',
                'permissions' => ['settings.view', 'settings.update'],
            ])
            ->assertSessionHasNoErrors();

        expect(
            Role::query()->where('name', 'within-reach')->sole()
                ->permissions->pluck('name')->sort()->values()->all(),
        )->toBe(['settings.update', 'settings.view']);
    });

    it('stops an editor widening a role beyond their own permissions', function (): void {
        $actor = actorWith(['role.update', 'settings.view']);

        $role = Role::query()->create(['name' => 'editable', 'guard_name' => 'web']);
        $role->syncPermissions(['settings.view']);

        $this->actingAs($actor)
            ->put("/roles/{$role->id}", ['permissions' => ['settings.view', 'user.delete']])
            ->assertSessionHasErrors('permissions');

        expect($role->fresh()->permissions->pluck('name')->all())->toBe(['settings.view']);
    });
});

describe('the role builder', function (): void {
    it('offers every permission that modules declare, grouped by module', function (): void {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->getJson('/roles/permissions')
            ->assertSuccessful()
            ->assertJsonPath('matrix.0.group', 'System')
            ->assertJsonFragment(['name' => 'user.assign-role'])
            ->assertJsonFragment(['name' => 'settings.update']);
    });

    it('leaves out modules that declare no permissions at all', function (): void {
        // Auth declares none — signing in is not a permission.
        $response = $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->getJson('/roles/permissions');

        $keys = collect($response->json('matrix'))
            ->flatMap(fn (array $group): array => array_column($group['modules'], 'key'));

        expect($keys)->not->toContain('auth')
            ->and($keys)->toContain('user');
    });

    /*
     * ⚠️ **The matrix is read against the sidebar.** An admin looks up the page
     * they mean and ticks what sits under it — so a module with no sidebar
     * entry must not appear as a heading of its own.
     */
    it('lists no card for a module that declares no permissions', function (): void {
        $response = $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->getJson('/roles/permissions');

        $keys = collect($response->json('matrix'))
            ->flatMap(fn (array $group): array => array_column($group['modules'], 'key'));

        expect($keys)
            ->not->toContain('auth')
            ->not->toContain('guide')
            ->toContain('dashboard', 'user', 'role', 'settings', 'log', 'export');
    });

    /*
     * ⚠️ Moved, never dropped. `permissionsUnder()` changes where a checkbox is
     * drawn, never what it is called, so existing roles keep working and
     * nothing has to be migrated. No shipped module uses it, so this registers
     * one for the test.
     */
    it('draws a screenless module’s permissions under the page that uses them', function (): void {
        app(ModuleRegistry::class)->register(new class extends Module
        {
            public function key(): string
            {
                return 'attachment';
            }

            public function abilities(): array
            {
                return ['download' => 'Download attachments'];
            }

            public function permissionsUnder(): ?string
            {
                return 'user';
            }
        });

        $response = $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->getJson('/roles/permissions');

        $modules = collect($response->json('matrix'))
            ->flatMap(fn (array $group): array => $group['modules'])
            ->keyBy('key');

        $users = collect($modules['user']['permissions']);
        $borrowed = $users->firstWhere('name', 'attachment.download');

        expect($modules)->not->toHaveKey('attachment')
            ->and($borrowed)->not->toBeNull()
            // Labelled with where it came from, so it does not read as one more
            // of the page's own checkboxes.
            ->and($borrowed['section'])->toBe('Attachment')
            ->and($users->firstWhere('name', 'user.view')['section'] ?? null)->toBeNull();
    });

    it('draws every dashboard widget permission on the Dashboard card', function (): void {
        $response = $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->getJson('/roles/permissions');

        $modules = collect($response->json('matrix'))
            ->flatMap(fn (array $group): array => $group['modules'])
            ->keyBy('key');

        $dashboard = collect($modules['dashboard']['permissions']);

        expect($dashboard->pluck('name'))
            ->toContain('dashboard.view', 'user.dashboard', 'log.dashboard')
            ->and($dashboard->firstWhere('name', 'log.dashboard')['label'])->toBe('Recent problems')
            ->and($dashboard->firstWhere('name', 'log.dashboard')['section'])->toBe('What appears on it')
            // Nothing but the view and widget permissions.
            ->and($dashboard->pluck('name')->reject(fn (string $name): bool => str_ends_with($name, '.dashboard')))
            ->toHaveCount(1);

        // Moved, not copied: the owner's card no longer carries it.
        expect(collect($modules['user']['permissions'])->pluck('name'))
            ->not->toContain('user.dashboard');
    });

    it('makes a role built through the UI work immediately, with no deploy', function (): void {
        // The measure of the whole project: create a role, attach it, and the
        // access it grants is live on the very next request.
        $admin = User::factory()->create()->assignRole('super-admin');

        $this->actingAs($admin)->post('/roles', [
            'name' => 'settings-reader',
            'description' => 'Can read settings and nothing else.',
            'permissions' => ['settings.view'],
        ])->assertSessionHasNoErrors();

        $staff = User::factory()->create();

        $this->actingAs($admin)
            ->put("/users/{$staff->id}/roles", ['roles' => ['settings-reader']])
            ->assertSessionHasNoErrors();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($staff->fresh())->get('/settings')->assertSuccessful();

        // ...and only that. The role carries `settings.view` alone, so the
        // rest of the module stays shut on the same next request.
        $this->actingAs($staff->fresh())
            ->post('/settings/general', ['log_level' => 'warning', 'log_retention_days' => 30])
            ->assertForbidden();
    });

    it('rejects a role name that is not kebab-case', function (): void {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->post('/roles', ['name' => 'Content Editor'])
            ->assertSessionHasErrors('name');
    });
});

describe('deleting', function (): void {
    it('deletes an ordinary role and revokes the access it granted', function (): void {
        $admin = User::factory()->create()->assignRole('super-admin');

        $role = Role::query()->create(['name' => 'temporary', 'guard_name' => 'web']);
        $role->syncPermissions(['settings.view']);

        $staff = User::factory()->create()->assignRole($role);

        $this->actingAs($staff)->get('/settings')->assertSuccessful();

        $this->actingAs($admin)->delete("/roles/{$role->id}")->assertRedirect('/roles');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($staff->fresh())->get('/settings')->assertForbidden();
    });
});

/*
 * ── The listing ─────────────────────────────────────────────────────────────
 *
 * ⚠️ Roles used to render into a plain table of their own, so this was the one
 * listing in the app with no search, no sorting and no page size. These defend
 * the shared `DataTable` contract the screen now speaks.
 */
describe('the listing', function (): void {
    it('paginates like every other listing', function (): void {
        $this->actingAs(actorWith(['role.view']))
            ->get('/roles')
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->component('role/index')
                    ->has('roles.data')
                    ->has('roles.meta')
                    ->where('filters.per_page', 10),
            );
    });

    it('searches on name and description', function (): void {
        Role::query()->create([
            'name' => 'warehouse-clerk',
            'guard_name' => 'web',
            'description' => 'Handles the store room.',
        ]);

        $this->actingAs(actorWith(['role.view']))
            ->get('/roles?search=warehouse')
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page->where(
                    'roles.data',
                    fn ($roles): bool => count($roles) === 1
                        && $roles[0]['name'] === 'warehouse-clerk',
                ),
            );

        // ⚠️ The description is searched too — it is what says what a role is
        // for, and the names are terse enough that it is often the only way in.
        $this->actingAs(actorWith(['role.view']))
            ->get('/roles?search=store room')
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page->where(
                    'roles.data',
                    fn ($roles): bool => count($roles) === 1,
                ),
            );
    });

    /*
     * ⚠️ `users_count` is the question this screen is usually opened with:
     * which roles are in use, and which were made once and forgotten. It sorts
     * on the counted column, not on a name.
     */
    it('sorts on how many people hold the role', function (): void {
        $this->actingAs(actorWith(['role.view']))
            ->get('/roles?sort=users&direction=desc')
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->where('filters.sort', 'users')
                    ->where('filters.direction', 'desc'),
            );
    });

    /*
     * ⚠️ An unknown sort key is dropped rather than fatal — a hand-edited URL
     * must not 500 a screen somebody reached while trying to fix access.
     */
    it('ignores a sort column that does not exist', function (): void {
        $this->actingAs(actorWith(['role.view']))
            ->get('/roles?sort=nonsense&direction=desc')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('filters.sort', null));
    });
});
