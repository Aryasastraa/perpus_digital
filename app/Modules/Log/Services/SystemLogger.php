<?php

declare(strict_types=1);

namespace App\Modules\Log\Services;

use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Models\SystemLog;
use App\Modules\Settings\Services\SystemSettings;
use App\Modules\Settings\SettingKey;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;
use Throwable;

/**
 * The one place a system log row is written.
 *
 * ⚠️ **Everything goes through here, including the automatic writers.** The
 * threshold, the request context and the never-fails guarantee are each a rule
 * that has to hold for every row; spread across the middleware, the observer
 * and the exception handler they would be three copies free to drift, and the
 * copy that drifted would be the one that stopped recording.
 */
final class SystemLogger
{
    /**
     * Record something, if this environment records things at that level.
     *
     * @param  array<string, mixed>  $context
     */
    public function log(
        LogLevel $level,
        LogEvent $event,
        string $message,
        array $context = [],
        ?int $status = null,
    ): ?SystemLog {
        if (! $this->records($level)) {
            return null;
        }

        /*
         * ⚠️ **Logging must never break the thing it is logging.** A full disk,
         * a migration mid-flight, a malformed UTF-8 byte in a message — each
         * would turn a request that merely wanted to record something into a
         * 500. So the write is guarded, and a failure falls back to the file
         * log rather than propagating.
         */
        try {
            return SystemLog::query()->create([
                'level' => $level,
                'event' => $event,
                'message' => $this->truncate($message),
                ...$this->requestContext(),
                'status' => $status,
                'context' => $context === [] ? null : $context,
                'created_at' => now(),
            ]);
        } catch (Throwable $failure) {
            Log::error('system log write failed: '.$failure->getMessage(), [
                'original' => $message,
            ]);

            return null;
        }
    }

    /** @param array<string, mixed> $context */
    public function info(LogEvent $event, string $message, array $context = []): ?SystemLog
    {
        return $this->log(LogLevel::Info, $event, $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function warning(LogEvent $event, string $message, array $context = []): ?SystemLog
    {
        return $this->log(LogLevel::Warning, $event, $message, $context);
    }

    /** @param array<string, mixed> $context */
    public function error(LogEvent $event, string $message, array $context = []): ?SystemLog
    {
        return $this->log(LogLevel::Error, $event, $message, $context);
    }

    /**
     * Whether this level is recorded at all here.
     *
     * ⚠️ Public because the callers that build an expensive context — diffing a
     * model's attributes, formatting a stack trace — should be able to ask
     * before doing the work, not after.
     */
    public function records(LogLevel $level): bool
    {
        return $level->atLeast($this->threshold());
    }

    /**
     * The lowest level this environment keeps.
     *
     * ⚠️ Falls back to `warning`, not `info`, when the configured value is
     * unrecognised. A typo in an env file is most likely to happen on the box
     * somebody is configuring — production — and the safe failure there is to
     * record less, not to quietly start recording everything.
     */
    public function threshold(): LogLevel
    {
        /*
         * ⚠️ Settings first, config second. The config value is resolved from
         * `APP_ENV` and stays the safe default a server starts with; the saved
         * setting is what makes raising the level on production a change
         * somebody can make and undo without a deploy.
         */
        $configured = (string) config('system-log.level');

        $saved = app(SystemSettings::class)->enum(
            SettingKey::LogLevel->value,
            $configured,
            array_column(LogLevel::cases(), 'value'),
        );

        return LogLevel::tryFrom($saved) ?? LogLevel::Warning;
    }

    /**
     * Who and where, taken from the current request.
     *
     * ⚠️ Returns nulls outside a request rather than guessing. A queued job and
     * a console command have no path and no signed-in user, and inventing one
     * would put a fabricated actor on a row an audit may later rely on.
     *
     * @return array<string, mixed>
     */
    private function requestContext(): array
    {
        $user = Auth::user();

        if (! app()->runningInConsole() && Request::instance()->getMethod() !== '') {
            $path = '/'.ltrim(Request::path(), '/');

            return [
                'user_id' => $user?->getAuthIdentifier(),
                'user_name' => $user?->name,
                'method' => Request::method(),
                'path' => $this->truncate($path),
                'ip' => Request::ip(),
                'module' => $this->moduleOf($path),
            ];
        }

        return [
            'user_id' => $user?->getAuthIdentifier(),
            'user_name' => $user?->name,
            'method' => null,
            'path' => null,
            'ip' => null,
            'module' => null,
        ];
    }

    /**
     * The module a path belongs to — its first segment.
     *
     * ⚠️ Not matched against the module registry. A path with no module (`/`,
     * or one a module no longer owns) still deserves a row, and a lookup that
     * refused to name it would leave the filter blank on exactly the rows
     * nobody can otherwise place.
     */
    private function moduleOf(string $path): ?string
    {
        $segment = trim(explode('?', $path, 2)[0], '/');
        $segment = explode('/', $segment, 2)[0];

        return $segment === '' ? null : mb_substr($segment, 0, 64);
    }

    /**
     * ⚠️ Cut to the column width here rather than letting the database do it.
     * MySQL in strict mode rejects the row outright, and the failure would land
     * in the `catch` above — losing the message entirely to save 40 characters
     * of it.
     */
    private function truncate(string $value, int $limit = 255): string
    {
        return mb_strlen($value) <= $limit
            ? $value
            : mb_substr($value, 0, $limit - 1).'…';
    }
}
