<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;

/**
 * A list entry that is nothing but a name: an author, a shelf location, and so on.
 *
 * @property int $id
 * @property string $name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
abstract class MasterRecord extends Model
{
    protected $fillable = ['name'];

    /**
     * The records that point at this entry. While any exist it cannot be deleted.
     *
     * @return Relation<covariant Model, covariant self, mixed>
     */
    abstract public function usage(): Relation;
}
