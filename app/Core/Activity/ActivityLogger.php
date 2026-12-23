<?php

declare(strict_types=1);

namespace App\Core\Activity;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records what someone did, so a detail sheet can show a history.
 *
 * A thin wrapper over `spatie/laravel-activitylog`.
 *
 * ⚠️ Thin on purpose. There is one `record()`; what varies between events is
 * *data*, not code: an `ActivityEvent` case and an array. Adding an event is
 * adding an enum case, not a method.
 *
 * ⚠️ Callers must not reach for `activity()` directly. Going through this class
 * is what guarantees every entry carries a log name and a causer — otherwise
 * some rows end up with no causer and the sheet shows "by —".
 */
final class ActivityLogger
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(
        Model $subject,
        ActivityEvent $event,
        array $properties = [],
    ): void {
        activity($event->logName())
            ->performedOn($subject)
            ->causedBy(Auth::user())
            ->withProperties($properties)
            ->event($event->value)
            ->log($event->value);
    }
}
