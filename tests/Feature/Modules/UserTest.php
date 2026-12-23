<?php

declare(strict_types=1);

use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/*
 * The User module. Two things are being defended here:
 *
 *  1. Every route needs its own permission, and `user.assign-role` is a
 *     genuinely separate power from `user.update`.
 *  2. Deleting a user never deletes what that user created: `created_by` and
 *     `updated_by` are audit trails, never ownership.
 */

beforeEach(function (): void {
    // Mirrors RoleSeeder. RefreshDatabase rolls seeded data back, so
    // super-admin has to be recreated for the tests that reach for it.
    app(SyncPermissions::class)();

    Role::query()->create([
        'name' => 'super-admin',
        'guard_name' => 'web',
        'description' => 'Full access to every module. Cannot be edited.',
        'is_system' => true,
    ])->syncPermissions(app(ModuleRegistry::class)->permissions());

    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function userWith(array $permissions = []): User
{
    $role = Role::query()->create([
        'name' => 'role-'.uniqid(),
        'guard_name' => 'web',
    ]);

    $role->syncPermissions($permissions);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    return User::factory()->create()->assignRole($role);
}

describe('access', function (): void {
    it('denies the user list to someone without user.view', function (): void {
        $this->actingAs(userWith())
            ->get('/users')
            ->assertForbidden();
    });

    it('allows the user list to someone holding exactly user.view', function (): void {
        $this->actingAs(userWith(['user.view']))
            ->get('/users')
            ->assertSuccessful();
    });

    it('does not let user.view unlock creating, editing or deleting', function (): void {
        $actor = userWith(['user.view']);
        $target = User::factory()->create();

        $this->actingAs($actor)->get('/users/create')->assertForbidden();
        $this->actingAs($actor)->post('/users', [])->assertForbidden();
        $this->actingAs($actor)->put("/users/{$target->id}", [])->assertForbidden();
        $this->actingAs($actor)->delete("/users/{$target->id}")->assertForbidden();
    });

    it('redirects guests to login rather than showing the module', function (): void {
        $this->get('/users')->assertRedirect('/login');
    });
});

describe('assigning roles', function (): void {
    it('treats user.update and user.assign-role as separate powers', function (): void {
        $target = User::factory()->create();

        // Editing a name must not imply handing out roles.
        $this->actingAs(userWith(['user.update']))
            ->put("/users/{$target->id}/roles", ['roles' => []])
            ->assertForbidden();

        // And vice versa.
        $this->actingAs(userWith(['user.assign-role']))
            ->put("/users/{$target->id}", ['name' => 'Nope'])
            ->assertForbidden();
    });

    it('assigns a role when the actor holds both the permission and the role contents', function (): void {
        $actor = userWith(['user.assign-role', 'settings.view']);

        $grantable = Role::query()->create(['name' => 'reader', 'guard_name' => 'web']);
        $grantable->syncPermissions(['settings.view']);

        $target = User::factory()->create();

        $this->actingAs($actor)
            ->put("/users/{$target->id}/roles", ['roles' => ['reader']])
            ->assertSessionHasNoErrors();

        expect($target->fresh()->hasRole('reader'))->toBeTrue();
    });

    it('refuses to grant a role holding permissions the actor does not hold', function (): void {
        // The whole point: user.assign-role must not become every permission.
        $actor = userWith(['user.assign-role']);

        $powerful = Role::query()->create(['name' => 'powerful', 'guard_name' => 'web']);
        $powerful->syncPermissions(['settings.update']);

        $target = User::factory()->create();

        $this->actingAs($actor)
            ->put("/users/{$target->id}/roles", ['roles' => ['powerful']])
            ->assertSessionHasErrors('roles');

        expect($target->fresh()->hasRole('powerful'))->toBeFalse();
    });

    it('stops someone assigning themselves super-admin', function (): void {
        $actor = userWith(['user.assign-role']);

        $this->actingAs($actor)
            ->put("/users/{$actor->id}/roles", ['roles' => ['super-admin']])
            ->assertSessionHasErrors('roles');

        expect($actor->fresh()->hasRole('super-admin'))->toBeFalse();
    });

    it('changes roles from the edit form', function (): void {
        // Regression: the edit form sent `roles` here, the request dropped
        // them, and the page said "User updated" with the old role intact.
        Role::query()->create(['name' => 'old', 'guard_name' => 'web']);
        Role::query()->create(['name' => 'new', 'guard_name' => 'web']);

        $target = User::factory()->create()->assignRole('old');

        $this->actingAs(User::factory()->create()->assignRole('super-admin'))
            ->put("/users/{$target->id}", ['name' => $target->name, 'roles' => ['new']])
            ->assertSessionHasNoErrors();

        expect($target->fresh()->getRoleNames()->all())->toBe(['new']);
    });

    it('leaves roles alone when the edit form sends none', function (): void {
        Role::query()->create(['name' => 'kept', 'guard_name' => 'web']);
        $target = User::factory()->create()->assignRole('kept');

        $this->actingAs(userWith(['user.update']))
            ->put("/users/{$target->id}", ['name' => 'Renamed'])
            ->assertSessionHasNoErrors();

        expect($target->fresh()->hasRole('kept'))->toBeTrue();
    });

    it('refuses roles on the edit form from someone without user.assign-role', function (): void {
        Role::query()->create(['name' => 'reader', 'guard_name' => 'web']);
        $target = User::factory()->create();

        $this->actingAs(userWith(['user.update']))
            ->put("/users/{$target->id}", ['name' => 'Renamed', 'roles' => ['reader']])
            ->assertSessionHasErrors('roles');

        expect($target->fresh()->hasRole('reader'))->toBeFalse();
    });

    it('refuses to grant an ungrantable role through the edit form', function (): void {
        $actor = userWith(['user.update', 'user.assign-role']);

        Role::query()->create(['name' => 'powerful', 'guard_name' => 'web'])
            ->syncPermissions(['settings.update']);

        $this->actingAs($actor)
            ->put("/users/{$actor->id}", ['name' => $actor->name, 'roles' => ['powerful']])
            ->assertSessionHasErrors('roles');

        expect($actor->fresh()->hasRole('powerful'))->toBeFalse();
    });

    it('still saves an account holding a role the actor could not grant', function (): void {
        // Keeping an existing role grants nothing, so it must not block
        // renaming someone more privileged than the actor.
        $actor = userWith(['user.update', 'user.assign-role']);

        Role::query()->create(['name' => 'powerful', 'guard_name' => 'web'])
            ->syncPermissions(['settings.update']);

        $target = User::factory()->create()->assignRole('powerful');

        $this->actingAs($actor)
            ->put("/users/{$target->id}", ['name' => 'Renamed', 'roles' => ['powerful']])
            ->assertSessionHasNoErrors();

        expect($target->fresh()->name)->toBe('Renamed');
    });

    it('ignores roles sent to the create endpoint by someone who cannot assign them', function (): void {
        $actor = userWith(['user.create']);

        Role::query()->create(['name' => 'reader', 'guard_name' => 'web'])
            ->syncPermissions(['settings.view']);

        $this->actingAs($actor)
            ->post('/users', [
                'name' => 'New Person',
                'email' => 'new@example.com',
                'roles' => ['reader'],
            ])
            ->assertSessionHasErrors('roles');

        expect(User::query()->where('email', 'new@example.com')->exists())->toBeFalse();
    });
});

describe('creating and updating', function (): void {
    it('creates an account that must change its password', function (): void {
        $actor = userWith(['user.create']);

        $this->actingAs($actor)->post('/users', [
            'name' => 'New Person',
            'email' => 'new@example.com',
        ])->assertRedirect('/users');

        $created = User::query()->where('email', 'new@example.com')->sole();

        expect($created->should_change_password)->toBeTrue()
            ->and($created->created_by)->toBe($actor->id)
            // An admin-made account has never been used by its owner.
            ->and($created->last_login_at)->toBeNull();
    });

    /*
     * ⚠️ The generated password used to be dropped, leaving an account nobody
     * could sign in to. It must reach the admin once, and actually work.
     */
    it('shows a generated password once, and it signs in', function (): void {
        $actor = userWith(['user.create', 'user.view']);

        $this->actingAs($actor)->post('/users', [
            'name' => 'New Person',
            'email' => 'new@example.com',
        ])->assertSessionHas('generated_password.email', 'new@example.com');

        $password = session('generated_password.password');

        expect(Hash::check($password, User::query()->where('email', 'new@example.com')->sole()->password))
            ->toBeTrue();

        $this->get('/users')->assertInertia(
            fn ($page) => $page->where('generated.password', $password),
        );

        $this->get('/users')->assertInertia(fn ($page) => $page->where('generated', null));
    });

    it('does not echo back a password the admin typed', function (): void {
        $this->actingAs(userWith(['user.create']))->post('/users', [
            'name' => 'New Person',
            'email' => 'new@example.com',
            'password' => 'Typed-Password-123',
        ])->assertSessionMissing('generated_password');
    });

    it('rejects an email already in use by a live account', function (): void {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->actingAs(userWith(['user.create']))
            ->post('/users', ['name' => 'X', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors('email');
    });

    it('frees an email once its account is soft deleted', function (): void {
        // Without a unique index over (email, deleted_at), this address would
        // stay reserved forever.
        $old = User::factory()->create(['email' => 'reuse@example.com']);
        $old->delete();

        $this->actingAs(userWith(['user.create']))
            ->post('/users', ['name' => 'Second', 'email' => 'reuse@example.com'])
            ->assertSessionHasNoErrors();

        expect(User::query()->where('email', 'reuse@example.com')->count())->toBe(1);
    });
});

describe('deleting', function (): void {
    it('soft deletes rather than erasing', function (): void {
        $target = User::factory()->create();

        $this->actingAs(userWith(['user.delete']))
            ->delete("/users/{$target->id}")
            ->assertRedirect('/users');

        expect(User::query()->find($target->id))->toBeNull()
            ->and(User::withTrashed()->find($target->id))->not->toBeNull();
    });

    it('keeps everything the deleted user created', function (): void {
        // The regression this whole rule exists for: created_by is an audit
        // trail, so deleting the creator must not cascade to their work.
        $creator = User::factory()->create();
        $made = User::factory()->create(['created_by' => $creator->id]);

        $this->actingAs(userWith(['user.delete']))
            ->delete("/users/{$creator->id}")
            ->assertRedirect('/users');

        $made->refresh();

        expect($made->exists)->toBeTrue()
            ->and($made->name)->not->toBeNull();
    });

    it('nulls created_by only when the creator is erased for good', function (): void {
        $creator = User::factory()->create();
        $made = User::factory()->create(['created_by' => $creator->id]);

        $creator->forceDelete();

        expect($made->fresh()->created_by)->toBeNull()
            ->and($made->fresh()->exists)->toBeTrue();
    });

    it('refuses to let someone delete their own account', function (): void {
        $actor = userWith(['user.delete']);

        $this->actingAs($actor)
            ->delete("/users/{$actor->id}")
            ->assertSessionHasErrors('user');

        expect(User::query()->find($actor->id))->not->toBeNull();
    });
});

describe('sign-in tracking', function (): void {
    it('records the moment of a successful sign-in', function (): void {
        $user = User::factory()->neverSignedIn()->create([
            'email' => 'tracked@example.com',
        ]);

        expect($user->last_login_at)->toBeNull();

        $this->post('/login', [
            'email' => 'tracked@example.com',
            'password' => 'password',
        ]);

        expect($user->fresh()->last_login_at)->not->toBeNull();
    });

    it('leaves last_login_at alone when sign-in fails', function (): void {
        $user = User::factory()->neverSignedIn()->create([
            'email' => 'wrong@example.com',
        ]);

        $this->post('/login', [
            'email' => 'wrong@example.com',
            'password' => 'not-the-password',
        ]);

        expect($user->fresh()->last_login_at)->toBeNull();
    });
});

describe('the list payload', function (): void {
    it('sends the pagination shape the table reads', function (): void {
        // Regression: the frontend read `links` as an array of page links and
        // crashed on a live page while every assertInertia test still passed,
        // because those never render React. Pin the shape instead.
        $this->actingAs(userWith(['user.view']))
            ->get('/users')
            ->assertInertia(fn ($page) => $page
                ->has('users.data')
                ->has('users.links.prev')
                ->has('users.links.next')
                ->has('users.meta.current_page')
                ->has('users.meta.last_page')
                ->has('users.meta.total')
                ->has('users.meta.from')
                ->has('users.meta.to'));
    });

    it('caps per_page so one request cannot ask for every row', function (): void {
        $this->actingAs(userWith(['user.view']))
            ->get('/users?per_page=99999')
            ->assertInertia(fn ($page) => $page->where('filters.per_page', 100));
    });
});
