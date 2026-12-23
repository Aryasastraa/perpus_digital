<?php

declare(strict_types=1);

namespace App\Modules\Export\Exceptions;

use RuntimeException;

/**
 * ⚠️ Refused **before** anything is written, never truncated. An export that
 * quietly returns the first 300 of 900 rows is worse than one that fails: the
 * spreadsheet looks complete, and whoever reads it has no way to know.
 */
final class ExportTooLarge extends RuntimeException
{
    public static function rows(int $found, int $limit): self
    {
        return new self(
            "This query matches {$found} rows, and an export is limited to {$limit}. ".
            'Narrow the conditions and try again.',
        );
    }
}
