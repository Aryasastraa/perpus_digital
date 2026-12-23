<?php

declare(strict_types=1);

namespace App\Modules\Log\Dashboard;

use App\Core\Dashboard\DashboardFilters;
use App\Core\Dashboard\DashboardWidget;
use App\Models\User;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Models\SystemLog;

/**
 * The most recent warnings and errors, as a short list linking to the log.
 *
 * Payload shape (`list` component):
 * `items: list<{id, label, meta?, href?}>` and an optional `empty` message.
 *
 * ⚠️ Shows only a handful of rows and links through to the log screen for the
 * rest: a dashboard panel is a pointer, not a second copy of the log.
 */
final class RecentProblemsWidget extends DashboardWidget
{
    private const LIMIT = 5;

    public function key(): string
    {
        return 'recent-problems';
    }

    public function title(): string
    {
        return 'Recent problems';
    }

    public function permission(): string
    {
        return 'log.dashboard';
    }

    public function component(): string
    {
        return 'list';
    }

    public function group(): string
    {
        return 'System';
    }

    public function order(): int
    {
        return 20;
    }

    public function size(): string
    {
        return 'md';
    }

    public function icon(): string
    {
        return 'TriangleAlert';
    }

    public function filters(): array
    {
        return ['period'];
    }

    public function build(User $user, DashboardFilters $filters): array
    {
        $rows = $filters->applyTo(SystemLog::query(), 'created_at')
            ->atLeast(LogLevel::Warning)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::LIMIT)
            ->get(['id', 'level', 'message', 'created_at']);

        return [
            'items' => $rows->map(fn (SystemLog $log): array => [
                'id' => $log->id,
                'label' => str($log->message)->limit(80)->toString(),
                'meta' => $log->level->label().' · '.$log->created_at?->diffForHumans(),
                'href' => '/system-logs',
            ])->all(),
            'empty' => 'Nothing has gone wrong in this period.',
        ];
    }
}
