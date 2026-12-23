<?php

declare(strict_types=1);

namespace App\Modules\Log;

/**
 * What kind of thing a row records.
 *
 * ⚠️ An enum rather than free-form strings, for the reason `ActivityEvent`
 * gives: written as literals at each call site, `login_failed` in one place and
 * a typo in another are both accepted, and the second never appears when the
 * screen filters for the first.
 *
 * ⚠️ **Coarse on purpose.** These name the *shape* of an event, not its
 * subject — `DataChanged` covers every model, with the table and id carried in
 * the row's context. A case per module would need a new case every time a
 * module is added, which is the kind of edit people forget.
 */
enum LogEvent: string
{
    /** An exception escaped, or a handler returned a server error. */
    case Exception = 'exception';

    /** A request finished with a 4xx or 5xx status. */
    case RequestFailed = 'request_failed';

    /** A record was created, updated or deleted. */
    case DataChanged = 'data_changed';

    /** A sign-in, sign-out, or a failed attempt. */
    case Auth = 'auth';

    /** A permission check refused something. */
    case AccessDenied = 'access_denied';

    /** Anything raised deliberately by application code. */
    case Application = 'application';

    public function label(): string
    {
        return match ($this) {
            self::Exception => 'Exception',
            self::RequestFailed => 'Failed request',
            self::DataChanged => 'Data change',
            self::Auth => 'Authentication',
            self::AccessDenied => 'Access denied',
            self::Application => 'Application',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(
            fn (self $event): array => [
                'value' => $event->value,
                'label' => $event->label(),
            ],
            self::cases(),
        );
    }
}
