<?php

declare(strict_types=1);

use App\Core\Dashboard\DashboardFilters;
use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\WidgetRegistry;
use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use App\Modules\Log\Models\SystemLog;
use Spatie\Permission\PermissionRegistrar;

/*
 * The dashboard's one job: show a person the panels they are allowed to see,
 * and nothing else.
 *
 * ⚠️ What these tests really guard is a **promise**, not a screen: a role built
 * through the role builder — *new roles without a deploy* — works on the first
 * screen a user sees after logging in. A dashboard that branched on role names
 * would fall through to a 403 for a role nobody had anticipated; the test named
 * "a role invented today gets a working dashboard" is the one that holds it.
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
 * A user holding exactly the given permissions, via a role built here — the
 * same way an administrator would build one through the UI.
 *
 * ⚠️ Takes the role **name** deliberately, so the tests can name roles after
 * what they would plausibly be called in a real system: a regression to
 * name-based dispatch would then find something to match on — and still fail,
 * because the widgets come from the permissions.
 *
 * @param  list<string>  $permissions
 */
function dashboardUserWithRole(array $permissions, string $roleName): User
{
    $role = Role::query()->create([
        'name' => $roleName,
        'guard_name' => 'web',
    ]);

    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return User::factory()->create()->assignRole($role);
}

/** @return list<string> */
function widgetKeysFor(User $user): array
{
    return array_column(app(WidgetRegistry::class)->payloadFor($user), 'key');
}

it('shows every widget to super-admin', function (): void {
    $user = User::factory()->create()->assignRole('super-admin');

    $keys = widgetKeysFor($user);

    // Every discovered widget, without listing them by hand: a widget added
    // tomorrow is covered the moment its class exists.
    expect($keys)->toHaveCount(app(WidgetRegistry::class)->enabled()->count())
        ->and($keys)->toContain('users-kpi', 'users-trend', 'users-by-role', 'recent-problems');
});

it('gives a role only the widgets its permissions grant', function (): void {
    $user = dashboardUserWithRole(['dashboard.view', 'user.dashboard'], 'people-team');

    expect(widgetKeysFor($user))
        ->toContain('users-kpi', 'users-trend', 'users-by-role')
        ->not->toContain('recent-problems');
});

/*
 * ⚠️ The point of the whole design. `operations` does not exist in this system;
 * it is created here exactly as an administrator would create it — a role, some
 * permissions ticked, no deploy — and it gets a working dashboard.
 *
 * Sabotage check: rewriting `WidgetRegistry::visibleTo()` to match on role names
 * makes this test fail.
 */
it('gives a role invented today a working dashboard, with no deploy', function (): void {
    $user = dashboardUserWithRole(['dashboard.view', 'log.dashboard'], 'operations');

    SystemLog::factory()->create(['level' => 'error', 'message' => 'Disk almost full']);

    $payload = app(WidgetRegistry::class)->payloadFor($user);

    expect(array_column($payload, 'key'))->toBe(['recent-problems']);

    $problems = collect($payload)->firstWhere('key', 'recent-problems');

    expect($problems['data']['items'])->toHaveCount(1)
        ->and($problems['data']['items'][0]['label'])->toBe('Disk almost full');
});

/*
 * ⚠️ Absent, not zero. A forbidden 0 and a real 0 are indistinguishable on
 * screen, so sending the widget with an empty value would both lie to the user
 * and leak the existence of the number.
 */
it('omits a forbidden widget entirely rather than sending it empty', function (): void {
    User::factory()->count(3)->create();

    $user = dashboardUserWithRole(['dashboard.view', 'log.dashboard'], 'operations');

    expect(widgetKeysFor($user))->not->toContain('users-kpi');
});

it('counts accounts in the user figures', function (): void {
    User::factory()->count(2)->create();
    User::factory()->neverSignedIn()->create();

    $actor = User::factory()->create()->assignRole('super-admin');

    $kpi = collect(app(WidgetRegistry::class)->payloadFor($actor))->firstWhere('key', 'users-kpi');
    $tiles = collect($kpi['data']['tiles'])->keyBy('label');

    expect($tiles['Total users']['value'])->toBe(4)
        ->and($tiles['Never signed in']['value'])->toBe(1)
        ->and($tiles['Password change pending']['value'])->toBe(1);
});

it('narrows the period-aware widgets by the filter bar', function (): void {
    User::factory()->create(['created_at' => now()->subDays(40)]);
    User::factory()->create(['created_at' => now()->subDays(2)]);

    $actor = User::factory()->create()->assignRole('super-admin');

    $filters = new DashboardFilters(from: now()->subDays(7)->startOfDay(), to: now()->endOfDay());

    $kpi = collect(app(WidgetRegistry::class)->payloadFor($actor, $filters))->firstWhere('key', 'users-kpi');

    // The actor and the 2-day-old user are new in the window; the 40-day-old one is not.
    expect($kpi['data']['tiles'][0]['caption'])->toBe('2 new in this period');
});

it('renders the page with the widgets the user may see', function (): void {
    $user = dashboardUserWithRole(['dashboard.view', 'user.dashboard'], 'people-team');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard/index')
            ->has('widgets', 3)
            ->has('controls')
            ->has('filters.from')
            ->has('filters.to'));
});

/*
 * ⚠️ Signing in is not a permission. Someone whose role grants nothing must
 * still land somewhere, and get an explanation instead of a 403.
 */
it('shows an empty dashboard, not a 403, to a user with no permissions', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard/index')
            ->has('widgets', 0));
});

it('keeps the dashboard behind auth', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
});

/*
 * ⚠️ Discovery, not a list. If widgets were registered in a central file, a new
 * one would need a second edit somewhere else — and the second edit is the one
 * that gets forgotten, silently.
 */
it('discovers widgets from the modules that own them', function (): void {
    $registry = app(WidgetRegistry::class);

    expect($registry->has('users-kpi'))->toBeTrue()
        ->and($registry->has('recent-problems'))->toBeTrue();
});

it('refuses two widgets claiming the same key', function (): void {
    $registry = new WidgetRegistry;

    $widget = new class extends DashboardWidget
    {
        public function key(): string
        {
            return 'duplicate';
        }

        public function title(): string
        {
            return 'Duplicate';
        }

        public function permission(): string
        {
            return 'dashboard.view';
        }

        public function build(User $user, DashboardFilters $filters): array
        {
            return ['value' => 1];
        }
    };

    $registry->register($widget);

    // Silently overwriting would make a panel disappear with no error, and the
    // module that lost it would still look correct on its own.
    expect(fn () => $registry->register(clone $widget))
        ->toThrow(InvalidArgumentException::class, 'duplicate');
});

it('leaves a disabled widget out without forgetting it exists', function (): void {
    $registry = new WidgetRegistry;

    $registry->register(new class extends DashboardWidget
    {
        public function key(): string
        {
            return 'switched-off';
        }

        public function title(): string
        {
            return 'Switched off';
        }

        public function permission(): string
        {
            return 'dashboard.view';
        }

        public function enabled(): bool
        {
            return false;
        }

        public function build(User $user, DashboardFilters $filters): array
        {
            return ['value' => 1];
        }
    });

    $user = User::factory()->create()->assignRole('super-admin');

    expect($registry->has('switched-off'))->toBeTrue()
        ->and($registry->payloadFor($user))->toBe([]);
});

describe('dashboard permissions per module', function (): void {
    it('separates using a module from seeing it on the dashboard', function (): void {
        $viewer = dashboardUserWithRole(['user.view'], 'user-staff');
        $watcher = dashboardUserWithRole(['user.dashboard'], 'user-watcher');

        expect(widgetKeysFor($viewer))->not->toContain('users-kpi')
            ->and(widgetKeysFor($watcher))->toContain('users-kpi');
    });

    it('declares a dashboard ability for every module that owns a widget', function (): void {
        $declared = app(ModuleRegistry::class)->permissions();

        foreach (app(WidgetRegistry::class)->enabled() as $widget) {
            expect($widget->permission())->toEndWith('.dashboard')
                ->and($declared)->toContain($widget->permission());
        }
    });
});
