<?php

declare(strict_types=1);

use App\Core\Dashboard\WidgetRegistry;
use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use App\Modules\Log\Models\SystemLog;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/*
 * The dashboard is the most N+1-prone screen in an application: many widgets
 * render at once, so one careless relation is multiplied by every panel and by
 * every row inside it.
 *
 * A dashboard has no row count of its own — it is a fixed set of widgets, each
 * returning a handful of records — so the listing guard (query count must not
 * grow with row count) cannot express the danger. This measures the property
 * that does matter: the query count must not grow with the number of
 * **records a widget summarises**.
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

/** Create `$count` problems for the list widget to summarise. */
function problemRows(int $count): void
{
    SystemLog::factory()->count($count)->create(['level' => 'error']);
}

/** Queries spent building every widget for this user. */
function queriesToBuildDashboard(User $user): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();

    app(WidgetRegistry::class)->payloadFor($user);

    $count = count(DB::getQueryLog());

    DB::disableQueryLog();

    return $count;
}

it('costs the same whether a widget summarises one record or five', function (): void {
    $user = User::factory()->create()->assignRole('super-admin');

    problemRows(1);

    /*
     * ⚠️ Discard the first measurement rather than comparing against it. The
     * first `can()` of a request loads the permission tables into Spatie's
     * cache, which costs a few queries **once**. Comparing a cold call against a
     * warm one would make the test pass by luck of the sign, and keep passing
     * with a real N+1 hidden underneath, because the cache saving and the N+1
     * cost move in opposite directions and cancel.
     */
    queriesToBuildDashboard($user);

    $one = queriesToBuildDashboard($user);

    problemRows(4);
    $five = queriesToBuildDashboard($user);

    expect($five)->toBe($one);
});

/*
 * A second, blunter guarantee: the whole dashboard is a small fixed number of
 * queries. This catches a widget added later that loops over models one by one —
 * a shape the test above would miss if the loop ran a constant number of times.
 *
 * ⚠️ Keep the allowance tight. Raising it to make a new widget fit is how a
 * dashboard slowly turns into one service that knows everything.
 */
it('builds every widget in a handful of queries', function (): void {
    $user = User::factory()->create()->assignRole('super-admin');

    problemRows(5);

    // Warm the permission cache first, for the reason given above.
    queriesToBuildDashboard($user);

    $widgets = app(WidgetRegistry::class)->enabled()->count();

    // One query per widget is the floor. The allowance covers the widgets that
    // legitimately cost more (the KPI block runs a period and a comparison).
    expect(queriesToBuildDashboard($user))->toBeLessThanOrEqual($widgets + 4);
});
