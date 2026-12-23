<?php

declare(strict_types=1);

namespace App\Modules\Auth;

use App\Core\Module\Module as BaseModule;

/**
 * Authentication: signing in and out of the application.
 *
 * Declares no abilities. Signing in is not a permission — a user who holds
 * no permissions at all must still be able to authenticate. Managing *who*
 * may sign in belongs to the User module, not here.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'auth';
    }

    public function name(): string
    {
        return 'Authentication';
    }

    public function description(): string
    {
        return 'Signing in and out. Grants no permissions of its own.';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 1;
    }

    public function abilities(): array
    {
        return [];
    }
}
