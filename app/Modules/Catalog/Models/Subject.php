<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

final class Subject extends MasterRecord
{
    /**
     * @return BelongsToMany<Book, $this>
     */
    public function usage(): BelongsToMany
    {
        return $this->belongsToMany(Book::class);
    }
}
