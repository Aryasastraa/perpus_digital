<?php

declare(strict_types=1);

namespace App\Core\Permission;

use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property string $name
 * @property string|null $description
 * @property bool $is_system
 */
final class Role extends SpatieRole
{
    protected $fillable = [
        'name',
        'guard_name',
        'description',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /**
     * System roles are defined in code and cannot be edited or removed
     * through the role management UI.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeEditable(Builder $query): Builder
    {
        return $query->where('is_system', false);
    }

    /**
     * ⚠️ Name and description only. A role's permissions are what somebody
     * would most like to search, but they live behind a pivot and matching them
     * would return a role because of a permission the listing does not show —
     * a result whose reason is invisible on the screen it appears on.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(
            $term !== null && $term !== '',
            fn (Builder $query): Builder => $query->where(
                fn (Builder $query) => $query
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%"),
            ),
        );
    }
}
