<?php

declare(strict_types=1);

namespace App\Core\Module;

use Illuminate\Support\Str;

/**
 * Base class for every module in the application.
 *
 * A module is the unit of the domain AND the unit of authorization:
 * the permissions a module declares here are the only permissions that
 * exist for it. Roles are then built by grouping these permissions.
 */
abstract class Module
{
    /**
     * Stable machine key for this module. Used as the permission prefix
     * and as the `module` column on the permissions table.
     *
     * Never rename this once it ships — permissions are keyed on it.
     */
    abstract public function key(): string;

    /**
     * Human-readable name, shown in the role builder UI.
     */
    public function name(): string
    {
        return Str::headline($this->key());
    }

    /**
     * Short description of what this module governs, shown in the UI.
     */
    public function description(): string
    {
        return '';
    }

    /**
     * Group modules under a heading in the role builder UI.
     */
    public function group(): string
    {
        return 'General';
    }

    /**
     * Display order within the group. Lower sorts first.
     */
    public function order(): int
    {
        return 100;
    }

    /**
     * The abilities this module exposes, keyed by ability name.
     *
     * The ability name is suffixed onto the module key to form the final
     * permission, e.g. ability `view` on module `user` becomes the
     * permission `user.view`.
     *
     * @return array<string, string> ability => human-readable label
     */
    abstract public function abilities(): array;

    /**
     * Fully-qualified permission names declared by this module.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        return array_map(
            fn (string $ability): string => $this->permission($ability),
            array_keys($this->abilities()),
        );
    }

    /**
     * Build the fully-qualified permission name for one ability.
     */
    public function permission(string $ability): string
    {
        return "{$this->key()}.{$ability}";
    }

    /**
     * Where this module's own screen lives, or null if it has none.
     *
     * ⚠️ Declared **by the module**, not by a hand-written list in the
     * frontend: a module that has to be registered in two places is invisible
     * the day someone forgets the second one — nothing fails, nothing errors,
     * the module simply is not there.

     *
     * Null is a real answer, not an oversight: `Auth` has no sidebar screen.
     */
    public function navigation(): ?string
    {
        return null;
    }

    /**
     * Lucide icon name for the sidebar entry, e.g. `Building2`.
     *
     * Named rather than imported because the icon is chosen here, in PHP, while
     * the component that draws it lives in TypeScript. The frontend maps the
     * name and falls back to a neutral icon if it does not know it — a module
     * with an unrecognised icon still appears, which is the whole point.
     */
    public function icon(): string
    {
        return 'Boxes';
    }

    /**
     * The module whose sidebar page these permissions belong under, or null to
     * stand on its own.
     *
     * ⚠️ **The role builder is read against the sidebar.** An admin looks up the
     * page they mean and ticks what sits under it. A module with no page of its
     * own has no heading to be found by, so its permissions are listed under
     * the page that uses them instead.
     *
     * ⚠️ This moves **where a permission is shown**, never what it is called or
     * what it guards. The names in the database are untouched, so existing roles
     * keep working and nothing has to be migrated — the grouping was the part
     * that was wrong, not the permissions.
     *
     * ⚠️ Returns a module key, not a group name. Groups are already derived
     * from `group()`; this answers the narrower question of which *page* owns
     * the checkbox, and pointing at a module means the target's own name and
     * ordering are reused rather than restated.
     */
    public function permissionsUnder(): ?string
    {
        return null;
    }

    /**
     * Whether this module is currently enabled. A disabled module keeps
     * its permissions in the database but stops registering routes.
     */
    public function enabled(): bool
    {
        return true;
    }
}
