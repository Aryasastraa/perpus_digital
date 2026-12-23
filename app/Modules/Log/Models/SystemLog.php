<?php

declare(strict_types=1);

namespace App\Modules\Log\Models;

use App\Modules\Log\Database\Factories\SystemLogFactory;
use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One thing the system did.
 *
 * ⚠️ **No `updated_at` and no soft delete.** A log row is a statement about a
 * moment; editing one is not a thing anybody should be able to do, and a row
 * that can be soft-deleted is a row an investigation can be quietly robbed of.
 * Rows leave this table one way only — `system-log:prune`, by age.
 *
 * @property int $id
 * @property LogLevel $level
 * @property LogEvent $event
 * @property string $message
 * @property int|null $user_id
 * @property string|null $user_name
 * @property string|null $method
 * @property string|null $path
 * @property int|null $status
 * @property string|null $ip
 * @property string|null $module
 * @property array<string, mixed>|null $context
 * @property Carbon|null $created_at
 */
final class SystemLog extends Model
{
    /** @use HasFactory<SystemLogFactory> */
    use HasFactory;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'level',
        'event',
        'message',
        'user_id',
        'user_name',
        'method',
        'path',
        'status',
        'ip',
        'module',
        'context',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'level' => LogLevel::class,
            'event' => LogEvent::class,
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Rows at this level or more severe.
     *
     * ⚠️ Compared by the stored rank, not alphabetically: `error` sorts before
     * `info` and `warning` as text, so a string comparison would return exactly
     * the wrong half of the table.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAtLeast(Builder $query, ?LogLevel $level): Builder
    {
        if ($level === null) {
            return $query;
        }

        return $query->whereIn('level', array_map(
            fn (LogLevel $case): string => $case->value,
            array_filter(
                LogLevel::cases(),
                fn (LogLevel $case): bool => $case->atLeast($level),
            ),
        ));
    }

    /**
     * ⚠️ Searches the message and the path, not the JSON context. A LIKE over a
     * serialised blob cannot use an index and matches the field *names* as
     * readily as the values, so "user" would return every row that has a user.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('message', 'like', "%{$term}%")
                ->orWhere('path', 'like', "%{$term}%")
                ->orWhere('user_name', 'like', "%{$term}%");
        });
    }

    protected static function newFactory(): SystemLogFactory
    {
        return SystemLogFactory::new();
    }
}
