<?php

declare(strict_types=1);

namespace App\Modules\User\Services;

use App\Core\Database\AppliesSorting;
use App\Core\Database\SortRequest;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Everything that happens to a staff account.
 *
 * Role assignment lives here too, but is only ever reached from a route
 * guarded by `user.assign-role` — the service trusts its caller to have
 * been authorized, exactly like every other service in the application.
 */
final class UserService
{
    use AppliesSorting;

    /**
     * Columns this listing lets a table header order by.
     *
     * The keys are what the header sends as `sort`; the values are the columns
     * ordered by. Nothing outside this map can reach the query.
     *
     * @var array<string, string>
     */
    public const SORTABLE = [
        'name' => 'name',
        'email' => 'email',
        'last_login_at' => 'last_login_at',
        'created_at' => 'created_at',
    ];

    /**
     * @param  array{search?: string|null, role?: string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(
        array $filters = [],
        int $perPage = 20,
        ?SortRequest $sort = null,
    ): LengthAwarePaginator {
        $query = User::query()
            ->with('roles:id,name')
            ->when(
                $filters['search'] ?? null,
                fn ($query, string $search) => $query->where(
                    fn ($query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"),
                ),
            )
            ->when(
                $filters['role'] ?? null,
                fn ($query, string $role) => $query->whereHas(
                    'roles',
                    fn ($query) => $query->where('name', $role),
                ),
            );

        return $this->applySort($query, $sort, self::SORTABLE, 'name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data  Validated by StoreUserRequest.
     */
    public function create(array $data, ?User $actor = null): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],

                // An admin creating an account never picks the password the
                // person keeps: whatever is set here must be changed on first
                // use. That is what `should_change_password` is for.
                'password' => $data['password'] ?? Str::password(16),
                'should_change_password' => true,
                'created_by' => $actor?->id,
            ]);

            if (isset($data['roles']) && is_array($data['roles'])) {
                $user->syncRoles($data['roles']);
            }

            return $user->load('roles:id,name');
        });
    }

    /**
     * Update the account's details, and its roles when `roles` is present.
     * UpdateUserRequest only lets `roles` through for an actor holding
     * `user.assign-role`.
     *
     * @param  array<string, mixed>  $data  Validated by UpdateUserRequest.
     */
    public function update(User $user, array $data, ?User $actor = null): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            $attributes = array_filter(
                [
                    'name' => $data['name'] ?? null,
                    'email' => $data['email'] ?? null,
                ],
                fn ($value): bool => $value !== null,
            );

            // A password set by someone other than the account holder must be
            // changed by them at next sign-in.
            if (! empty($data['password'])) {
                $attributes['password'] = $data['password'];
                $attributes['should_change_password'] = $actor?->id !== $user->id;
            }

            $attributes['updated_by'] = $actor?->id;

            $user->update($attributes);

            if (isset($data['roles']) && is_array($data['roles'])) {
                $user->syncRoles($data['roles']);
            }

            return $user->load('roles:id,name');
        });
    }

    /**
     * @param  list<string>  $roles  Role names to grant, replacing any current ones.
     */
    public function assignRoles(User $user, array $roles, ?User $actor = null): User
    {
        return DB::transaction(function () use ($user, $roles, $actor): User {
            $user->syncRoles($roles);
            $user->update(['updated_by' => $actor?->id]);

            return $user->load('roles:id,name');
        });
    }

    /**
     * Soft delete. Everything the account created stays exactly where it is:
     * `created_by` is an audit trail, not ownership.
     */
    public function delete(User $user): void
    {
        $user->delete();
    }

    /**
     * Record a successful sign-in. Called by the Auth module.
     */
    public function recordLogin(User $user): void
    {
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
    }

    /**
     * The account setting its own password, which is what clears the flag.
     *
     * ⚠️ Separate from {@see self::update()} because the flag moves the other
     * way here. There, a password set by an admin *raises* it; here the holder
     * has chosen their own, so nobody else knows it and the obligation is
     * discharged. Folding the two together would need `update()` to guess which
     * case it was in, and it already guesses once (`$actor?->id !== $user->id`).
     *
     * ⚠️ `password` is not force-filled: the model casts it to `hashed`, and
     * bypassing that would store the plain text. A reminder to let the cast do the
     * hashing rather than doing it by hand.
     */
    public function changeOwnPassword(User $user, string $password): User
    {
        return DB::transaction(function () use ($user, $password): User {
            $user->update([
                'password' => $password,
                'should_change_password' => false,
                'updated_by' => $user->id,
            ]);

            return $user;
        });
    }
}
