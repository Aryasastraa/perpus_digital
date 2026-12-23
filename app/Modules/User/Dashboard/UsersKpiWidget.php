<?php

declare(strict_types=1);

namespace App\Modules\User\Dashboard;

use App\Core\Dashboard\DashboardFilters;
use App\Core\Dashboard\DashboardWidget;
use App\Models\User;

/**
 * The headline account figures, as one block of tiles.
 *
 * Payload shape (`kpi-grid` component):
 * `tiles: list<{label, value, caption, icon, tone, delta_percent?}>`.
 * `tone` is `neutral|positive|warning|negative`; `icon` is a Lucide name.
 *
 * ⚠️ **One widget holding several numbers, not several widgets.** They share a
 * period and a permission, and the viewer reads them as one block.
 *
 * ⚠️ Counts come from conditional aggregates in **one** round trip rather than
 * one `->count()` per tile.
 */
final class UsersKpiWidget extends DashboardWidget
{
    public function key(): string
    {
        return 'users-kpi';
    }

    public function title(): string
    {
        return 'Users';
    }

    public function permission(): string
    {
        return 'user.dashboard';
    }

    public function component(): string
    {
        return 'kpi-grid';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 1;
    }

    public function size(): string
    {
        return 'full';
    }

    public function icon(): string
    {
        return 'Users';
    }

    /**
     * Only the "new accounts" tile follows the period; the others describe the
     * state of the system right now.
     */
    public function filters(): array
    {
        return ['period'];
    }

    public function build(User $user, DashboardFilters $filters): array
    {
        $row = User::query()
            ->toBase()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN last_login_at >= ? THEN 1 ELSE 0 END) AS active', [now()->subDays(30)])
            ->selectRaw('SUM(CASE WHEN last_login_at IS NULL THEN 1 ELSE 0 END) AS never')
            ->selectRaw('SUM(CASE WHEN should_change_password = ? THEN 1 ELSE 0 END) AS pending', [true])
            ->whereNull('deleted_at')
            ->first();

        $total = (int) ($row->total ?? 0);
        $new = $filters->applyTo(User::query(), 'created_at')->count();

        $window = $filters->previousPeriod();
        $previous = $window === null ? null : $window->applyTo(User::query(), 'created_at')->count();

        return [
            'tiles' => [
                [
                    'label' => 'Total users',
                    'value' => $total,
                    'caption' => $filters->from === null && $filters->to === null
                        ? 'all accounts'
                        : number_format($new).' new in this period',
                    'icon' => 'Users',
                    'tone' => 'neutral',

                    // ⚠️ Null, not 0, when there is nothing to compare against:
                    // a jump from nothing to something is not "+100%".
                    'delta_percent' => $previous !== null && $previous > 0
                        ? round(($new - $previous) / $previous * 100, 1)
                        : null,
                ],
                [
                    'label' => 'Active',
                    'value' => (int) ($row->active ?? 0),
                    'caption' => 'signed in during the last 30 days',
                    'icon' => 'UserCheck',
                    'tone' => 'positive',
                ],
                [
                    'label' => 'Never signed in',
                    'value' => (int) ($row->never ?? 0),
                    'caption' => 'accounts nobody has used yet',
                    'icon' => 'Clock',
                    'tone' => ((int) ($row->never ?? 0)) > 0 ? 'warning' : 'neutral',
                ],
                [
                    'label' => 'Password change pending',
                    'value' => (int) ($row->pending ?? 0),
                    'caption' => 'must pick their own password',
                    'icon' => 'KeyRound',
                    'tone' => ((int) ($row->pending ?? 0)) > 0 ? 'warning' : 'neutral',
                ],
            ],
        ];
    }
}
