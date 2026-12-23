<?php

declare(strict_types=1);

namespace App\Modules\User\Dashboard;

use App\Core\Dashboard\DashboardFilters;
use App\Core\Dashboard\DashboardWidget;
use App\Core\Permission\Role;
use App\Models\User;

/**
 * How accounts are spread across roles, as a donut.
 *
 * Payload shape (`donut` component):
 * `total: int` and `slices: list<{label, value, percent, color}>`.
 *
 * ⚠️ A user holding several roles counts once under each, so the slices can sum
 * to more than the number of accounts. The total shown is the sum of slices,
 * which is what keeps the percentages honest.
 */
final class UsersByRoleWidget extends DashboardWidget
{
    /** @var list<string> */
    private const COLORS = ['#2563eb', '#f59e0b', '#10b981', '#8b5cf6', '#ef4444', '#06b6d4', '#94a3b8'];

    public function key(): string
    {
        return 'users-by-role';
    }

    public function title(): string
    {
        return 'Users by role';
    }

    public function permission(): string
    {
        return 'user.dashboard';
    }

    public function component(): string
    {
        return 'donut';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 11;
    }

    public function size(): string
    {
        return 'md';
    }

    public function icon(): string
    {
        return 'ShieldCheck';
    }

    public function build(User $user, DashboardFilters $filters): array
    {
        // One query: roles with their member count. Roles nobody holds are left
        // out — an invisible slice with a visible legend entry reads as a bug.
        $roles = Role::query()
            ->withCount('users')
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role): bool => $role->users_count > 0)
            ->values();

        $total = (int) $roles->sum('users_count');

        return [
            'total' => $total,
            'slices' => $roles->map(fn (Role $role, int $index): array => [
                'label' => $role->name,
                'value' => $role->users_count,
                'percent' => $total > 0 ? round($role->users_count / $total * 100, 1) : 0.0,
                'color' => self::COLORS[$index % count(self::COLORS)],
            ])->all(),
        ];
    }
}
