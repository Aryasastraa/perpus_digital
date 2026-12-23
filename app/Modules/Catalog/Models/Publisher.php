<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

final class Publisher extends MasterRecord
{
    /**
     * @return HasMany<Book, $this>
     */
    public function usage(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
