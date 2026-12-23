<?php

declare(strict_types=1);

namespace App\Modules\Role;

use App\Core\Module\Module as BaseModule;

/**
 * Roles: named bundles of permissions, assembled by admins through the UI.
 *
 * This is the module that makes "a new role without a deploy" true. Roles
 * are data; the permissions they may hold come from what modules declare.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'role';
    }

    public function name(): string
    {
        return 'Role';
    }

    public function description(): string
    {
        return 'Roles and the permissions they grant.';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 3;
    }

    public function navigation(): string
    {
        return '/roles';
    }

    public function icon(): string
    {
        return 'ShieldCheck';
    }

    public function abilities(): array
    {
        return [
            'view' => 'View roles and their permissions',
            'create' => 'Create a role',
            'update' => 'Edit a role and the permissions it grants',
            'delete' => 'Delete a role',
        ];
    }
}
