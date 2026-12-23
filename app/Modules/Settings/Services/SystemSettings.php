<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Reads and writes the single values an operator may change without a deploy.
 *
 * ⚠️ **Every read carries the code's own default.** A setting nobody has saved
 * has no row, and the table may not exist at all — during the migration that
 * creates it, or on a console command run before migrating. Falling back rather
 * than failing is what lets these be introduced one at a time without a flag
 * day, and is why `get()` swallows a database error instead of propagating it:
 * a settings table that cannot be read must not take the application down with it.
 *
 * ⚠️ **Cached as one map, not one entry per key.** The screens that read these
 * read them on every request, and a query each would put this table on the hot
 * path it was added to stay off. One key means one lookup however many settings exist.
 */
final class SystemSettings
{
    private const CACHE_KEY = 'system-settings';

    /** Cleared on every write, so a saved value is live on the next request. */
    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function integer(string $key, int $default): int
    {
        $value = $this->get($key);

        // ⚠️ `is_numeric` rather than a cast: `(int) 'abc'` is 0, which for a
        // retention window would mean "delete everything" — a typo must fall
        // back to the default, not to a destructive number.
        return $value !== null && is_numeric($value) ? (int) $value : $default;
    }

    public function boolean(string $key, bool $default): bool
    {
        return match ($this->get($key)) {
            '1' => true,
            '0' => false,
            default => $default,
        };
    }

    public function string(string $key, string $default): string
    {
        $value = $this->get($key);

        return $value !== null && trim($value) !== '' ? $value : $default;
    }

    /** @param array<int, string> $allowed */
    public function enum(string $key, string $default, array $allowed): string
    {
        $value = $this->get($key);

        return $value !== null && in_array($value, $allowed, true) ? $value : $default;
    }

    public function set(string $key, ?string $value, ?int $by = null): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'updated_by' => $by],
        );

        $this->forget();
    }

    private function get(string $key): ?string
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * ⚠️ **A failed read is not cached.** `rememberForever` would store the
     * empty array it got while the table did not yet exist, and every setting
     * would then read as its default until something cleared the cache by hand
     * — long after the migration that would have fixed it.
     *
     * @return array<string, string|null>
     */
    private function all(): array
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (is_array($cached)) {
            return $cached;
        }

        try {
            $values = SystemSetting::query()->pluck('value', 'key')->all();
        } catch (Throwable) {
            return [];
        }

        Cache::forever(self::CACHE_KEY, $values);

        return $values;
    }
}
