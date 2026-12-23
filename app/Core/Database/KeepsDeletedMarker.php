<?php

declare(strict_types=1);

namespace App\Core\Database;

/**
 * Keeps a `deleted_marker` column in step with `deleted_at`.
 *
 * ⚠️ Exists because `unique(x, deleted_at)` does not prevent duplicates: MySQL
 * and SQLite both treat NULLs as distinct inside a unique index, so two live
 * rows satisfy it. The marker is a plain non-null column — 0 while the row is
 * live, the deletion timestamp once it is not — so live rows share a value and
 * collide, while deleted rows step aside and release the name.
 *
 * `SoftDeletes` knows nothing about the column, so these two events are what
 * make it work. Written once here rather than copied into each model: copies
 * of the same eight lines are that many places for one of them to be subtly
 * different.
 *
 * Requires: `SoftDeletes`, and a `deleted_marker` column on the table.
 */
trait KeepsDeletedMarker
{
    public static function bootKeepsDeletedMarker(): void
    {
        static::deleted(function ($model): void {
            // A force delete removes the row outright, so there is nothing to
            // mark; and a `deleted` event without a timestamp is not a soft
            // delete at all.
            if ($model->isForceDeleting() || $model->deleted_at === null) {
                return;
            }

            // ⚠️ The primary key, **not** the deletion timestamp.
            //
            // The first version of this used `deleted_at->getTimestamp()`, and
            // a test caught what that misses: the marker only has to be unique
            // among *deleted* rows, and a timestamp is only unique to the
            // second. Deleting the same name twice inside one second made two
            // dead rows collide with each other — so the second delete failed,
            // for a reason no one would guess from the error.
            //
            // The key is unique for the life of the table, so dead rows can
            // never collide, however fast they pile up. It is never 0, because
            // ids start at 1 — which is what keeps it distinct from a live row.
            static::withTrashed()
                ->whereKey($model->getKey())
                ->update(['deleted_marker' => $model->getKey()]);
        });

        static::restored(function ($model): void {
            $model->forceFill(['deleted_marker' => 0])->saveQuietly();
        });
    }
}
