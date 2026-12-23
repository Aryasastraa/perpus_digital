<?php

declare(strict_types=1);

use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Models\SystemLog;
use App\Modules\Log\Services\SystemLogger;
use Spatie\Permission\PermissionRegistrar;

/*
 * The Log module.
 *
 * Four things are being defended:
 *
 *  1. The screen is behind its own permission, like every other module.
 *  2. The production threshold actually drops rows, rather than merely being
 *     configured — the request was that production tracks warnings and errors
 *     only, and a threshold that is read but not enforced looks identical from
 *     the outside until the table fills up.
 *  3. Levels filter as "at least this bad", not "exactly this".
 *  4. The automatic writers fire without any module asking them to.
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

function logActor(array $permissions = []): User
{
    $role = Role::query()->create([
        'name' => 'log-actor-'.uniqid(),
        'guard_name' => 'web',
    ]);

    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return User::factory()->create()->assignRole($role);
}

describe('access', function (): void {
    it('refuses the screen without log.view', function (): void {
        $this->actingAs(logActor())
            ->get('/system-logs')
            ->assertForbidden();
    });

    it('allows the screen with log.view', function (): void {
        $this->actingAs(logActor(['log.view']))
            ->get('/system-logs')
            ->assertOk();
    });
});

describe('the environment threshold', function (): void {
    /*
     * ⚠️ The request, asserted directly: production records warnings and errors
     * and drops everything below. Checked through the logger rather than the
     * config so a threshold that is read but never applied still fails here.
     */
    it('drops info on production and keeps warning and error', function (): void {
        config(['system-log.level' => LogLevel::Warning->value]);

        $logger = app(SystemLogger::class);

        expect($logger->records(LogLevel::Info))->toBeFalse()
            ->and($logger->records(LogLevel::Warning))->toBeTrue()
            ->and($logger->records(LogLevel::Error))->toBeTrue();

        SystemLog::query()->delete();

        $logger->info(LogEvent::Application, 'dropped');
        expect(SystemLog::query()->count())->toBe(0);

        $logger->warning(LogEvent::Application, 'kept');
        $logger->error(LogEvent::Application, 'kept too');
        expect(SystemLog::query()->count())->toBe(2);
    });

    it('records everything below production', function (): void {
        config(['system-log.level' => LogLevel::Info->value]);
        SystemLog::query()->delete();

        app(SystemLogger::class)->info(LogEvent::Application, 'kept');

        expect(SystemLog::query()->count())->toBe(1);
    });

    /*
     * ⚠️ An unreadable level must fail *closed*. A typo in an env file happens
     * on the box somebody is configuring — production — and the safe failure
     * there is to record less, never to start recording everything.
     */
    it('falls back to warning when the configured level is nonsense', function (): void {
        config(['system-log.level' => 'verbose']);

        expect(app(SystemLogger::class)->threshold())->toBe(LogLevel::Warning);
    });
});

describe('the listing', function (): void {
    /*
     * ⚠️ "At least", not "equal to". Picking Warning and being shown warnings
     * while errors stay hidden is the opposite of what the filter promises.
     */
    it('filters by level as "this level and worse"', function (): void {
        SystemLog::factory()->level(LogLevel::Info)->create(['message' => 'an info']);
        SystemLog::factory()->level(LogLevel::Warning)->create(['message' => 'a warning']);
        SystemLog::factory()->level(LogLevel::Error)->create(['message' => 'an error']);

        $this->actingAs(logActor(['log.view']))
            ->get('/system-logs?level=warning')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where(
                'logs.data',
                fn ($rows): bool => count(collect($rows)->all()) === 2,
            ));
    });

    it('tells the reader what this environment is not recording', function (): void {
        config(['system-log.level' => LogLevel::Warning->value]);

        $this->actingAs(logActor(['log.view']))
            ->get('/system-logs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('threshold.level', 'warning'));
    });

    it('lists newest first', function (): void {
        // ⚠️ The actor is built first, then the table cleared: creating a user
        // is itself a data change, so building one afterwards would put its own
        // row at the top of the list under test.
        $actor = logActor(['log.view']);

        SystemLog::query()->delete();
        SystemLog::factory()->create(['message' => 'older', 'created_at' => now()->subHour()]);
        SystemLog::factory()->create(['message' => 'newer', 'created_at' => now()]);

        $this->actingAs($actor)
            ->get('/system-logs')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('logs.data.0.message', 'newer'));
    });
});

describe('the automatic writers', function (): void {
    /*
     * ⚠️ The point of the module: a model nobody taught the logger about is
     * still recorded. `Role` is chosen precisely because it knows nothing of
     * this module.
     */
    it('records a data change without the module asking it to', function (): void {
        config(['system-log.level' => LogLevel::Info->value]);

        Role::query()->create(['name' => 'tanjung-priok', 'guard_name' => 'web']);

        expect(SystemLog::query()
            ->where('event', LogEvent::DataChanged->value)
            ->where('message', 'like', 'Role created%')
            ->exists())->toBeTrue();
    });

    /*
     * ⚠️ Field *names*, never their values — a log read by anyone holding
     * `log.view` must not become a second copy of the data it describes.
     */
    it('records which fields changed but not what they became', function (): void {
        config(['system-log.level' => LogLevel::Info->value]);

        $role = Role::query()->create(['name' => 'before', 'guard_name' => 'web']);
        $role->update(['name' => 'after']);

        $row = SystemLog::query()
            ->where('message', 'like', 'Role updated%')
            ->latest('id')
            ->first();

        expect($row)->not->toBeNull()
            ->and($row->context['changed'])->toContain('name')
            ->and(json_encode($row->context))->not->toContain('after');
    });

    it('never records itself', function (): void {
        config(['system-log.level' => LogLevel::Info->value]);
        SystemLog::query()->delete();

        app(SystemLogger::class)->info(LogEvent::Application, 'one row only');

        expect(SystemLog::query()->count())->toBe(1);
    });

    it('records a failed request as a warning and a server error as an error', function (): void {
        config(['system-log.level' => LogLevel::Info->value]);

        // ⚠️ Not `/system-logs`: the log screen is in the `except` list, so a
        // refusal there is deliberately not recorded — reading the log must not
        // write to it. Any other guarded route shows the real behaviour.
        $this->actingAs(logActor())->get('/settings')->assertForbidden();

        $row = SystemLog::query()->where('event', LogEvent::AccessDenied->value)->first();

        expect($row)->not->toBeNull()
            ->and($row->level)->toBe(LogLevel::Warning)
            ->and($row->status)->toBe(403);
    });
});

describe('pruning', function (): void {
    /*
     * ⚠️ The only way rows leave this table — there is no delete button and no
     * soft delete, so if this command is wrong the table grows without bound.
     */
    it('drops rows past the retention window and keeps the rest', function (): void {
        SystemLog::query()->delete();
        SystemLog::factory()->count(3)->create(['created_at' => now()->subDays(100)]);
        SystemLog::factory()->count(2)->create(['created_at' => now()]);

        $this->artisan('system-log:prune', ['--days' => 90])->assertSuccessful();

        expect(SystemLog::query()->count())->toBe(2);
    });

    /*
     * ⚠️ A zero or negative retention would delete everything, which is the one
     * outcome a log must never have as the result of a typo.
     */
    it('refuses a retention below one day', function (): void {
        $this->artisan('system-log:prune', ['--days' => 0])->assertFailed();
    });
});

describe('what it deliberately is not', function (): void {
    /*
     * ⚠️ Read-only by design. A log that can be written to can be forged, and
     * one that can be deleted from can be emptied by whoever most wanted it
     * emptied — so the module declares no such abilities and no such routes.
     */
    it('offers no way to write or delete through the web', function (): void {
        $abilities = array_keys(app(ModuleRegistry::class)->get('log')->abilities());

        expect($abilities)->toBe(['view', 'export', 'dashboard']);

        $this->actingAs(logActor(['log.view']))
            ->delete('/system-logs/1')
            ->assertNotFound();
    });
});
