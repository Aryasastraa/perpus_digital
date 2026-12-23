<?php

declare(strict_types=1);

namespace App\Core\Permission;

/**
 * What a permission sync changed.
 */
final readonly class SyncResult
{
    /**
     * @param  list<string>  $created  Permissions newly written to the database.
     * @param  list<string>  $updated  Permissions whose module/label changed.
     * @param  list<string>  $stale  In the database but no longer declared in code.
     * @param  list<string>  $pruned  Stale permissions that were deleted.
     * @param  list<string>  $granted  Permissions super-admin was missing and now holds.
     */
    public function __construct(
        public array $created = [],
        public array $updated = [],
        public array $stale = [],
        public array $pruned = [],
        public array $granted = [],
    ) {}

    public function changed(): bool
    {
        return $this->created !== []
            || $this->updated !== []
            || $this->pruned !== []
            || $this->granted !== [];
    }
}
