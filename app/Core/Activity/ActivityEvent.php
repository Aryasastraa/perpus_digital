<?php

declare(strict_types=1);

namespace App\Core\Activity;

/**
 * Every kind of thing that gets recorded against a record.
 *
 * ⚠️ An enum rather than free-form strings: event names written as literals at
 * each call site let `record_created` in one place and a typo in another both be
 * accepted, and the second would simply never show up when a history sheet
 * filtered for the first. A typo here does not compile.
 *
 * To add an event: add a case, then give it a `logName()` (which feed it belongs
 * to) and a `label()` (what the history sheet prints).
 */
enum ActivityEvent: string
{
    case Created = 'record_created';
    case Updated = 'record_updated';
    case Deleted = 'record_deleted';

    /**
     * Which feed this event belongs to.
     *
     * A feed is what a history sheet queries by, so changing a value here hides
     * every row already written under it.
     */
    public function logName(): string
    {
        return match ($this) {
            self::Created,
            self::Updated,
            self::Deleted => 'record',
        };
    }

    /**
     * Human-readable label for the history sheet.
     */
    public function label(): string
    {
        return match ($this) {
            self::Created => 'Created',
            self::Updated => 'Updated',
            self::Deleted => 'Deleted',
        };
    }
}
