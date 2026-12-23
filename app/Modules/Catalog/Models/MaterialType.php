<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a title is made of: text, audio-visual, map. Loan rules will read it.
 */
final class MaterialType extends MasterRecord
{
    /**
     * @return HasMany<Book, $this>
     */
    public function usage(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
