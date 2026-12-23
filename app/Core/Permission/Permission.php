<?php

declare(strict_types=1);

namespace App\Core\Permission;

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * @property string $name
 * @property string|null $module
 * @property string|null $label
 */
final class Permission extends SpatiePermission
{
    protected $fillable = [
        'name',
        'guard_name',
        'module',
        'label',
    ];

    /**
     * The module that declares this permission, if it is still declared.
     */
    public function module(): ?Module
    {
        return app(ModuleRegistry::class)->moduleFor($this->name);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForModule(Builder $query, string $module): Builder
    {
        return $query->where('module', $module);
    }
}
