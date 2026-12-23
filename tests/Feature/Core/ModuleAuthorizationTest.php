<?php

declare(strict_types=1);

use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

/*
 * The point of the whole module system: access is decided by permissions,
 * never by role names. If these ever start passing for the wrong reason,
 * the module system has failed its main goal.
 *
 * `/users` and `/roles` stand in for "any permissioned module screen".
 */

beforeEach(function (): void {
    app(SyncPermissions::class)();
});

function userWithPermissions(array $permissions = []): User
{
    $role = Role::query()->create([
        'name' => 'role-'.uniqid(),
        'guard_name' => 'web',
    ]);

    $role->syncPermissions($permissions);

    return User::factory()->create()->assignRole($role);
}

it('denies a signed-in user who holds no permissions', function (): void {
    $this->actingAs(userWithPermissions())
        ->get('/users')
        ->assertForbidden();
});

it('allows a user holding exactly the permission the route requires', function (): void {
    $this->actingAs(userWithPermissions(['user.view']))
        ->get('/users')
        ->assertSuccessful();
});

it('does not let one permission unlock the rest of the module', function (): void {
    $user = userWithPermissions(['user.view']);

    // Reading users must not imply editing or deleting them.
    // ⚠️ A real row, because route-model binding resolves before the `can:`
    // middleware runs — a made-up id would answer 404 and the assertion would
    // pass for the wrong reason, saying nothing about permissions at all.
    $other = User::factory()->create();

    $this->actingAs($user)->delete("/users/{$other->id}")->assertForbidden();
    $this->actingAs($user)->put("/users/{$other->id}")->assertForbidden();
});

it('does not let a permission on one module unlock another', function (): void {
    $this->actingAs(userWithPermissions(['user.view']))
        ->get('/roles')
        ->assertForbidden();
});

it('redirects guests to the login page instead of showing the module', function (): void {
    $this->get('/users')->assertRedirect('/login');
});

it('grants access through any role that carries the permission', function (): void {
    // Two different roles, same permission — the role's name is irrelevant.
    $this->actingAs(userWithPermissions(['user.view']))
        ->get('/users')
        ->assertSuccessful();

    $this->actingAs(userWithPermissions(['user.view', 'user.create']))
        ->get('/users')
        ->assertSuccessful();
});

it('revokes access as soon as the permission is taken off the role', function (): void {
    $user = userWithPermissions(['user.view']);

    $this->actingAs($user)->get('/users')->assertSuccessful();

    $user->roles()->first()->syncPermissions([]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->actingAs($user->fresh())->get('/users')->assertForbidden();
});

it('shares the users own permissions with the frontend and nothing more', function (): void {
    $this->actingAs(userWithPermissions(['user.view']))
        ->get('/users')
        ->assertInertia(fn ($page) => $page
            ->where('access.permissions', ['user.view'])
            ->where('access.modules', ['user']));
});

it('shares no access at all for guests', function (): void {
    $this->get('/login')
        ->assertInertia(fn ($page) => $page
            ->where('access.permissions', [])
            ->where('access.modules', []));
});
