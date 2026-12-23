<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

final class Location extends MasterRecord
{
    /**
     * @return HasMany<BookItem, $this>
     */
    public function usage(): HasMany
    {
        return $this->hasMany(BookItem::class);
    }
}
