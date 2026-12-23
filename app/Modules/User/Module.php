<?php

declare(strict_types=1);

namespace App\Modules\User;

use App\Core\Module\Module as BaseModule;

/**
 * User accounts: the people who sign in and use the application.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'user';
    }

    public function name(): string
    {
        return 'User';
    }

    public function description(): string
    {
        return 'Accounts that can sign in to the application.';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 2;
    }

    public function navigation(): string
    {
        return '/users';
    }

    public function icon(): string
    {
        return 'Users';
    }

    public function abilities(): array
    {
        return [
            'view' => 'View users',
            'create' => 'Add a user',
            'update' => 'Edit user details',
            'delete' => 'Delete users',

            // Kept apart from `update` on purpose: handing someone a role is
            // far more dangerous than correcting the spelling of their name.
            'assign-role' => 'Assign roles to a user',
            'dashboard' => 'See the user figures on the dashboard',
        ];
    }
}
