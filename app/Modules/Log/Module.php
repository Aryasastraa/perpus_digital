<?php

declare(strict_types=1);

namespace App\Modules\Log;

use App\Core\Module\Module as BaseModule;

/**
 * What the system did, and what broke.
 *
 * ⚠️ **Read-only, and that is the whole design.** The abilities are `view` and
 * `export` — there is no create, no update, no delete. A log somebody can write
 * to is a log that can be forged, and one they can delete from is one that can
 * be emptied by whoever most wanted it emptied.
 *
 * ⚠️ Distinct from `activity_log`, which records what staff did to the business
 * — who changed which record. That feed belongs to the people doing the work;
 * this screen belongs to whoever keeps the system running.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'log';
    }

    public function name(): string
    {
        return 'System Log';
    }

    public function description(): string
    {
        return 'What the system recorded: failures, sign-ins, and data changes.';
    }

    public function group(): string
    {
        return 'System';
    }

    /** Last in System: the screen read when something else has gone wrong. */
    public function order(): int
    {
        return 50;
    }

    public function navigation(): string
    {
        return '/system-logs';
    }

    public function icon(): string
    {
        return 'ScrollText';
    }

    public function abilities(): array
    {
        return [
            'view' => 'View the system log',
            'export' => 'Export the system log',
            'dashboard' => 'See recent problems on the dashboard',
        ];
    }
}
