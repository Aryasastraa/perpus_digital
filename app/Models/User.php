<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database\KeepsDeletedMarker;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

/**
 * An account that can sign in.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property Carbon|null $email_verified_at
 * @property bool $should_change_password
 * @property Carbon|null $last_login_at
 * @property Carbon|null $guide_seen_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'email', 'password', 'should_change_password', 'created_by', 'updated_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, KeepsDeletedMarker, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'guide_seen_at' => 'datetime',
            'password' => 'hashed',
            'should_change_password' => 'boolean',
        ];
    }

    /**
     * The account that created this one.
     *
     * Nullable, and stays nullable: a deleted creator must never take the
     * accounts they made along with them.
     *
     * @return BelongsTo<self, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'updated_by');
    }

    /**
     * Accounts that have never signed in — useful for finding people who were
     * given an account but never used it.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeNeverSignedIn(Builder $query): Builder
    {
        return $query->whereNull('last_login_at');
    }
}
