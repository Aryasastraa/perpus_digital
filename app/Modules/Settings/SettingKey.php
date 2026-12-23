<?php

declare(strict_types=1);

namespace App\Modules\Settings;

/**
 * The keys `system_settings` stores, in one place.
 *
 * ⚠️ **An enum rather than string literals at each call site**, for the reason
 * `LogEvent` gives: written by hand, a typo in the writer and a typo in the
 * reader are both accepted, and the setting silently keeps its default forever.
 * A misspelled case does not compile.
 *
 * To add a setting: add a case here, read it through `SystemSettings` with a
 * default, and expose it on a settings screen.
 */
enum SettingKey: string
{
    /** The lowest level the system log records. */
    case LogLevel = 'log.level';

    /** How many days `system-log:prune` keeps a row. */
    case LogRetentionDays = 'log.retention_days';
}
