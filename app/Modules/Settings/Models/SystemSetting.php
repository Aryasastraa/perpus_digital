<?php

declare(strict_types=1);

namespace App\Modules\Settings\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One configurable value.
 *
 * ⚠️ Read through `SystemSettings`, never queried directly by the screens that
 * depend on it. The cast and the fallback live there, and a caller reaching past
 * it would get a string where it wanted a number — and would miss the cache.
 *
 * @property string $key
 * @property string|null $value
 * @property int|null $updated_by
 */
final class SystemSetting extends Model
{
    protected $fillable = ['key', 'value', 'updated_by'];

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
