<?php

declare(strict_types=1);

namespace App\Modules\Export\Dataset\Sources;

use App\Models\User;
use App\Modules\Export\Dataset\Dataset;
use App\Modules\Export\Dataset\Field;
use App\Modules\Export\Dataset\FieldType;
use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Models\SystemLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * The system log, guarded by the Log module's own `export` ability.
 *
 * Shows the other shape a dataset takes: enum columns (`FieldType::Enum`)
 * whose filter values come from the server, and a `multiline` text column.
 */
final class SystemLogs extends Dataset
{
    public function key(): string
    {
        return 'system-logs';
    }

    public function label(): string
    {
        return 'System log';
    }

    public function group(): string
    {
        return 'System';
    }

    public function permissions(): array
    {
        return ['log.export'];
    }

    public function query(User $user): Builder
    {
        return SystemLog::query()->orderByDesc('created_at');
    }

    public function fields(): array
    {
        return [
            new Field(
                key: 'created_at',
                label: 'When',
                group: 'Entry',
                type: FieldType::Date,
                resolve: fn (SystemLog $l) => $l->created_at,
            ),
            new Field(
                key: 'level',
                label: 'Level',
                group: 'Entry',
                type: FieldType::Enum,
                resolve: fn (SystemLog $l): string => $l->level->label(),
                options: fn (User $viewer): array => LogLevel::options(),
            ),
            new Field(
                key: 'event',
                label: 'Event',
                group: 'Entry',
                type: FieldType::Enum,
                resolve: fn (SystemLog $l): string => $l->event->value,
                options: fn (User $viewer): array => LogEvent::options(),
            ),
            new Field(
                key: 'module',
                label: 'Module',
                group: 'Entry',
                type: FieldType::String,
                resolve: fn (SystemLog $l): ?string => $l->module,
            ),
            new Field(
                key: 'message',
                label: 'Message',
                group: 'Entry',
                type: FieldType::String,
                resolve: fn (SystemLog $l): string => $l->message,
                multiline: true,
            ),
            new Field(
                key: 'user_name',
                label: 'User',
                group: 'Request',
                type: FieldType::String,
                resolve: fn (SystemLog $l): ?string => $l->user_name,
            ),
            new Field(
                key: 'path',
                label: 'Path',
                group: 'Request',
                type: FieldType::String,
                resolve: fn (SystemLog $l): ?string => $l->path,
            ),
            new Field(
                key: 'status',
                label: 'HTTP status',
                group: 'Request',
                type: FieldType::Number,
                resolve: fn (SystemLog $l): ?int => $l->status,
            ),
            new Field(
                key: 'ip',
                label: 'IP address',
                group: 'Request',
                type: FieldType::String,
                resolve: fn (SystemLog $l): ?string => $l->ip,
            ),
        ];
    }
}
