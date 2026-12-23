<?php

declare(strict_types=1);

namespace App\Modules\Log;

use Psr\Log\LogLevel as Psr;

/**
 * The three levels this system records.
 *
 * ⚠️ **Three, not the eight PSR-3 defines.** Eight levels sound richer and in
 * practice collapse to guesswork: nobody agrees where `notice` ends and
 * `warning` begins, so the same event gets filed under three different levels
 * by three different call sites and the filter stops meaning anything. Three
 * map onto the only questions a reader actually asks — what happened, what
 * looks wrong, what broke.
 *
 * ⚠️ The values are the PSR-3 spellings, so a row can be handed to Laravel's
 * own logger (and any log reader downstream) without translation. `Error`
 * therefore covers what the request called "fatal error" as well: PSR-3's
 * `critical`/`emergency` are the same event seen from the same seat, and
 * splitting them would put the decision "is this bad or very bad" at every
 * call site.
 */
enum LogLevel: string
{
    /** Something happened, and it went as intended. */
    case Info = Psr::INFO;

    /** Something looks wrong but the system carried on. */
    case Warning = Psr::WARNING;

    /** Something broke. A request failed, or an exception escaped. */
    case Error = Psr::ERROR;

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Info',
            self::Warning => 'Warning',
            self::Error => 'Error',
        };
    }

    /**
     * Rank, for "this level and everything more severe".
     *
     * ⚠️ Spelled out rather than taken from the enum's order, so reordering the
     * cases for display cannot quietly change what production records.
     */
    public function severity(): int
    {
        return match ($this) {
            self::Info => 1,
            self::Warning => 2,
            self::Error => 3,
        };
    }

    public function atLeast(self $minimum): bool
    {
        return $this->severity() >= $minimum->severity();
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(
            fn (self $level): array => [
                'value' => $level->value,
                'label' => $level->label(),
            ],
            self::cases(),
        );
    }
}
