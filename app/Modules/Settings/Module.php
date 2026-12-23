<?php

declare(strict_types=1);

namespace App\Modules\Settings;

use App\Core\Module\Module as BaseModule;

/**
 * System settings: the values an operator may change without a deploy.
 *
 * The landing page (`/settings`) is a list of cards, one per screen. To add a
 * settings screen: create its controller + route in this module, then add a
 * card for it in `SettingsController::index()`.
 *
 * ⚠️ **`super-admin` is not what gates this**, despite being the only role
 * expected to hold it. The permission is `settings.*` like every other module,
 * because a promise kept in two places is silent when forgotten.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'settings';
    }

    public function name(): string
    {
        return 'Settings';
    }

    public function description(): string
    {
        return 'System-wide values an operator can change without a deploy.';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 10;
    }

    /**
     * The landing page, not one screen: the sidebar should not make a single
     * settings screen the face of the whole module.
     */
    public function navigation(): string
    {
        return '/settings';
    }

    public function icon(): string
    {
        return 'Settings';
    }

    public function abilities(): array
    {
        return [
            'view' => 'View settings',
            'update' => 'Change settings',
        ];
    }
}
