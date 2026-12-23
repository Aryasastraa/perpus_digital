<?php

declare(strict_types=1);

use App\Core\Module\ModuleRegistry;
use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use App\Modules\User\Services\UserService;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/*
 * The journey a person actually takes: open the app, sign in, land somewhere.
 *
 * `route('dashboard')` is named in LoginRequest::getRedirectUrl(), so if that
 * route ever disappears, signing in breaks with a 500 rather than a redirect.
 * These tests are what catch that.
 */

beforeEach(function (): void {
    app(SyncPermissions::class)();

    Role::query()->create([
        'name' => 'super-admin',
        'guard_name' => 'web',
        'description' => 'Full access to every module. Cannot be edited.',
        'is_system' => true,
    ])->syncPermissions(app(ModuleRegistry::class)->permissions());

    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

it('lands on the dashboard after a successful sign-in', function (): void {
    User::factory()->create(['email' => 'staff@example.com']);

    $this->post('/login', [
        'email' => 'staff@example.com',
        'password' => 'password',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

it('gives the ordinary error for an unknown email', function (): void {
    $this->post('/login', [
        'email' => 'nobody@example.com',
        'password' => 'wrong',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('shows the dashboard to a user who holds no permissions at all', function (): void {
    // Signing in is not a permission. Someone with no role must still have
    // somewhere to land.
    //
    // Enforced by the dashboard route declaring no `can:` middleware.
    $this->actingAs(User::factory()->create())
        ->get('/dashboard')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('dashboard/index')
            ->where('access.modules', []));
});

it('keeps the dashboard behind auth', function (): void {
    $this->get('/dashboard')->assertRedirect('/login');
});

it('sends the user back to where they were headed before signing in', function (): void {
    User::factory()->create(['email' => 'staff@example.com'])
        ->assignRole('super-admin');

    // Bounced to login on the way to /users...
    $this->get('/users')->assertRedirect('/login');

    // ...and returned there once signed in, not dumped on the dashboard.
    $this->post('/login', [
        'email' => 'staff@example.com',
        'password' => 'password',
    ])->assertRedirect('/users');
});

it('tells the frontend which modules to put in the sidebar', function (): void {
    $role = Role::query()->create(['name' => 'reader', 'guard_name' => 'web']);
    $role->syncPermissions(['settings.view']);

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    // The sidebar is drawn from access.modules, so a user who cannot open
    // Users and Roles is never shown links to them.
    $this->actingAs(User::factory()->create()->assignRole($role))
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page->where('access.modules', ['settings']));
});

it('signs the user out and drops their session', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});

it('shares the flash message a controller set', function (): void {
    $actor = User::factory()->create()->assignRole('super-admin');

    $this->actingAs($actor)
        ->post('/users', ['name' => 'New Person', 'email' => 'new@example.com'])
        ->assertRedirect('/users');

    $this->actingAs($actor)
        ->get('/users')
        ->assertInertia(fn ($page) => $page->where('flash.status', 'User created.'));
});

/*
 * Forcing a password change on first sign-in.
 *
 * ⚠️ The flag was already written in places — `UserService::create()` and
 * `UserService::update()` when an admin sets someone else's password — and
 * read in none. An account could be handed a password
 * two people knew and go on using it forever. What is defended here is that
 * the flag now *holds*, that it holds for the whole session rather than just
 * the login request, and that it grants nothing on its own.
 */
describe('forced password change', function (): void {
    function mustChangePassword(array $attributes = []): User
    {
        return User::factory()->create([
            'should_change_password' => true,
            ...$attributes,
        ]);
    }

    it('redirects to the change-password screen after signing in', function (): void {
        mustChangePassword(['email' => 'fresh@example.com']);

        $this->post('/login', [
            'email' => 'fresh@example.com',
            'password' => 'password',
        ]);

        $this->get('/dashboard')->assertRedirect('/password/change');
    });

    /*
     * ⚠️ The point of enforcing this in middleware rather than at login. A
     * redirect issued only on the login request is escaped by typing any URL.
     */
    it('holds the user there on later requests, not just at login', function (): void {
        $user = mustChangePassword();

        $this->actingAs($user)->get('/users')->assertRedirect('/password/change');
        $this->actingAs($user)->get('/roles')->assertRedirect('/password/change');
    });

    it('lets the change-password screen itself through', function (): void {
        $this->actingAs(mustChangePassword())
            ->get('/password/change')
            ->assertOk();
    });

    // Someone who cannot finish must still be able to leave.
    it('lets them sign out', function (): void {
        $this->actingAs(mustChangePassword())
            ->post('/logout')
            ->assertRedirect();

        $this->assertGuest();
    });

    it('does not touch an account whose password is its own', function (): void {
        $this->actingAs(User::factory()->create(['should_change_password' => false]))
            ->get('/dashboard')
            ->assertOk();
    });

    it('clears the flag once a new password is set', function (): void {
        $user = mustChangePassword();

        $this->actingAs($user)
            ->put('/password/change', [
                'current_password' => 'password',
                'password' => 'Sunflower9!Ridge',
                'password_confirmation' => 'Sunflower9!Ridge',
            ])
            ->assertSessionHasNoErrors();

        $user->refresh();

        expect($user->should_change_password)->toBeFalse()
            ->and(Hash::check('Sunflower9!Ridge', $user->password))->toBeTrue();
    });

    it('lets them reach the rest of the app afterwards', function (): void {
        $user = mustChangePassword();

        $this->actingAs($user)->put('/password/change', [
            'current_password' => 'password',
            'password' => 'Sunflower9!Ridge',
            'password_confirmation' => 'Sunflower9!Ridge',
        ]);

        $this->actingAs($user->fresh())->get('/dashboard')->assertOk();
    });

    /*
     * ⚠️ The session is already authenticated, so this looks redundant — and is
     * the one place it is not. The premise of the screen is that somebody else
     * knows this password, which makes an unattended session the case to guard.
     */
    it('refuses without the current password', function (): void {
        $user = mustChangePassword();

        $this->actingAs($user)
            ->put('/password/change', [
                'current_password' => 'wrong-password',
                'password' => 'Sunflower9!Ridge',
                'password_confirmation' => 'Sunflower9!Ridge',
            ])
            ->assertSessionHasErrors('current_password');

        expect($user->fresh()->should_change_password)->toBeTrue();
    });

    it('refuses the password they were given', function (): void {
        $this->actingAs(mustChangePassword())
            ->put('/password/change', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');
    });

    it('refuses a confirmation that does not match', function (): void {
        $this->actingAs(mustChangePassword())
            ->put('/password/change', [
                'current_password' => 'password',
                'password' => 'Sunflower9!Ridge',
                'password_confirmation' => 'Sunflower9!Different',
            ])
            ->assertSessionHasErrors('password');
    });

    /*
     * ⚠️ Changing your own password is not a permission. The account most
     * likely to be held here is one created minutes ago, holding nothing.
     */
    it('asks for no permission to change your own password', function (): void {
        $this->actingAs(mustChangePassword())
            ->put('/password/change', [
                'current_password' => 'password',
                'password' => 'Sunflower9!Ridge',
                'password_confirmation' => 'Sunflower9!Ridge',
            ])
            ->assertSessionHasNoErrors();
    });

    // An admin resetting someone's password raises the flag again.
    it('comes back when an admin sets the password for them', function (): void {
        $user = User::factory()->create(['should_change_password' => false]);

        app(UserService::class)->update(
            $user,
            ['password' => 'Sunflower9!Ridge'],
            User::factory()->create(),
        );

        expect($user->fresh()->should_change_password)->toBeTrue();
    });
});
