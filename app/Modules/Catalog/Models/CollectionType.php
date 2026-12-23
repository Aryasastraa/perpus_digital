<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Which collection a copy belongs to: general, textbook, reserve. Loan rules
 * will read it.
 */
final class CollectionType extends MasterRecord
{
    /**
     * @return HasMany<BookItem, $this>
     */
    public function usage(): HasMany
    {
        return $this->hasMany(BookItem::class);
    }
}
