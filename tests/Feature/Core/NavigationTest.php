<?php

declare(strict_types=1);

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/*
 * The sidebar shows every module the viewer can reach.
 *
 * ⚠️ The sidebar used to be able to forget a module: it kept its own
 * hand-written array of entries in `use-navigation.ts`, so shipping a module
 * took a second edit in another language, and forgetting it failed in total
 * silence — a complete, permissioned module that simply was not there. Each
 * module now declares its own entry (`Module::navigation()`), and this test is
 * what keeps that guarantee from decaying back into a convention.
 */

beforeEach(function (): void {
    app(SyncPermissions::class)();

    Role::query()->create([
        'name' => 'super-admin',
        'guard_name' => 'web',
        'is_system' => true,
    ])->syncPermissions(app(ModuleRegistry::class)->permissions());

    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

/**
 * Every module that declares a screen, straight from the registry.
 *
 * @return list<string>
 */
function navigableModuleKeys(): array
{
    return app(ModuleRegistry::class)
        ->enabled()
        ->filter(fn (Module $module): bool => $module->navigation() !== null)
        ->keys()
        ->values()
        ->all();
}

it('offers super-admin every module that has a screen', function (): void {
    $actor = User::factory()->create()->assignRole('super-admin');

    $response = $this->actingAs($actor)->get('/dashboard')->assertOk();

    $shared = $response->viewData('page')['props']['access']['navigation'];
    $keys = array_column($shared, 'key');

    // ⚠️ Asked of the registry, not of a list written here. A list in the test
    // would be a *third* place to forget, and the whole point is that there is
    // now only one.
    expect($keys)->toEqualCanonicalizing(navigableModuleKeys());
});

/*
 * ⚠️ Named explicitly. The assertion above would already cover it, but a
 * regression there reads as an abstract count mismatch; naming it makes the
 * failure say what broke.
 */
it('includes every module that ships a screen', function (): void {
    $actor = User::factory()->create()->assignRole('super-admin');

    $response = $this->actingAs($actor)->get('/dashboard')->assertOk();
    $keys = array_column($response->viewData('page')['props']['access']['navigation'], 'key');

    expect($keys)->toContain('user', 'role', 'settings', 'log', 'export');
});

/*
 * ⚠️ Auth, Dashboard and Guide are absent on purpose, and that has to stay a
 * *decision* rather than drift into an oversight. Auth has no screen behind the
 * sidebar; Dashboard and Guide are open to everyone, so the frontend pins them
 * (`DASHBOARD` and `GUIDE` in `use-navigation.ts`) instead of listing them by
 * permission.
 */
it('leaves out the modules whose entry the frontend pins itself', function (): void {
    $actor = User::factory()->create()->assignRole('super-admin');

    $response = $this->actingAs($actor)->get('/dashboard')->assertOk();
    $keys = array_column($response->viewData('page')['props']['access']['navigation'], 'key');

    expect($keys)->not->toContain('auth', 'dashboard', 'guide')
        // Still modules the viewer holds permissions for — it is only the
        // sidebar entry that is absent, not the access.
        ->and($response->viewData('page')['props']['access']['modules'])
        ->toContain('dashboard');
});

it('shows a module only to someone who can reach it', function (): void {
    $role = Role::query()->create(['name' => 'users-only', 'guard_name' => 'web']);
    $role->syncPermissions(['user.view']);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $actor = User::factory()->create()->assignRole($role);

    $response = $this->actingAs($actor)->get('/dashboard')->assertOk();
    $keys = array_column($response->viewData('page')['props']['access']['navigation'], 'key');

    expect($keys)->toBe(['user']);
});

/*
 * ⚠️ An entry missing a url or an icon would render as a dead link or a blank
 * square — the kind of half-broken that survives review because the page still
 * loads.
 */
it('gives every entry everything the sidebar needs to draw it', function (): void {
    $actor = User::factory()->create()->assignRole('super-admin');

    $response = $this->actingAs($actor)->get('/dashboard')->assertOk();

    foreach ($response->viewData('page')['props']['access']['navigation'] as $entry) {
        expect($entry['url'])->toStartWith('/')
            ->and($entry['title'])->not->toBe('')
            ->and($entry['icon'])->not->toBe('')
            ->and($entry['group'])->not->toBe('');
    }
});

/*
 * ⚠️ Every group a module declares must be listed in `GROUP_ORDER` in
 * `use-navigation.ts`. An unlisted group is appended rather than dropped, so
 * forgetting it does not hide the section — it silently pushes it to the end,
 * which is why the order is asserted here and not just the membership.
 */
it('keeps the sidebar group order in step with the groups modules declare', function (): void {
    $order = file_get_contents(resource_path('js/core/hooks/use-navigation.ts'));

    // Read as a *list*, not as a line of source, so Prettier wrapping the array
    // does not break the test without anything being wrong.
    preg_match('/const GROUP_ORDER = \[(.*?)\];/s', $order, $matches);

    expect($matches)->not->toBeEmpty('GROUP_ORDER is no longer declared as an array literal.');

    preg_match_all("/'([^']+)'/", $matches[1], $names);

    $declared = app(ModuleRegistry::class)->enabled()
        ->filter(fn (Module $module): bool => $module->navigation() !== null)
        ->map(fn (Module $module): string => $module->group())
        ->unique()
        ->values()
        ->all();

    expect($names[1])->toBe(['General', 'Perpustakaan', 'System'])
        ->and($names[1])->toContain(...$declared);
});

/*
 * ⚠️ **Every sidebar link must resolve to a route.** Declaring a nav entry and
 * registering a route are two acts, and nothing else connects them — a module
 * can look complete from every angle except the one the user clicks.
 *
 * It checks `navigation()` against the **route table**, not against a list
 * written here: a hard-coded list of valid paths would be a third place to keep
 * in sync, and would go stale in exactly the way this test exists to prevent.
 */
it('points every sidebar entry at a route that exists', function (): void {
    $paths = collect(app('router')->getRoutes())
        ->filter(fn ($route): bool => in_array('GET', $route->methods(), true))
        ->map(fn ($route): string => '/'.ltrim($route->uri(), '/'))
        ->unique();

    $broken = collect(app(ModuleRegistry::class)->all())
        ->filter(fn (Module $module): bool => $module->navigation() !== null)
        ->reject(fn (Module $module): bool => $paths->contains($module->navigation()))
        ->map(fn (Module $module): string => $module->key().' → '.$module->navigation())
        ->values()
        ->all();

    expect($broken)->toBe(
        [],
        'These modules put a link in the sidebar that resolves to nothing, so '
            .'clicking them returns 404: '.implode(', ', $broken)
            .'. A module with no screen should return null from navigation() — '
            .'null is a real answer, not an oversight.',
    );
});
