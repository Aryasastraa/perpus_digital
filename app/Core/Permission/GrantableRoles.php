<?php

declare(strict_types=1);

namespace App\Core\Permission;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Support\Collection;

/**
 * Answers one question: may this person hand out this role?
 *
 * The rule is that nobody may grant permissions they do not hold themselves.
 * Without it, a single permission — `user.assign-role`, or `role.update` —
 * silently becomes every permission in the system: build a role holding
 * everything, give it to yourself, reload.
 *
 * This is the one guard that keeps "roles are data" from meaning "anyone who
 * edits data is an admin".
 */
final class GrantableRoles
{
    /**
     * Permissions held by $role that $actor does not hold.
     *
     * An empty result means the role is safe for this person to grant.
     *
     * @return Collection<int, string>
     */
    public function beyond(Authorizable $actor, Role $role): Collection
    {
        return $role->permissions
            ->pluck('name')
            ->reject(fn (string $permission): bool => $actor->can($permission))
            ->values();
    }

    /**
     * @param  list<string>  $names  Role names.
     * @return Collection<int, Role> Roles the actor may not grant.
     */
    public function ungrantable(Authorizable $actor, array $names): Collection
    {
        return Role::query()
            ->whereIn('name', $names)
            ->with('permissions:id,name')
            ->get()
            ->filter(fn (Role $role): bool => $this->beyond($actor, $role)->isNotEmpty())
            ->values();
    }

    /**
     * Whether $actor holds every permission in $permissions.
     *
     * @param  list<string>  $permissions
     */
    public function holdsAll(Authorizable $actor, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! $actor->can($permission)) {
                return false;
            }
        }

        return true;
    }
}
