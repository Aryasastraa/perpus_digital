<?php

declare(strict_types=1);

use App\Core\Permission\Role;
use App\Core\Permission\SyncPermissions;
use App\Models\User;
use Illuminate\Support\Str;

/*
 * A missing page file is invisible server-side: Inertia happily returns the
 * component name and the browser is what breaks. These tests assert the file
 * actually exists, so renaming or moving a page fails here instead of in
 * someone's browser.
 *
 * The path rules must stay in step with the resolver in resources/js/app.tsx
 * and the preload block in resources/views/app.blade.php.
 */

function pageFileFor(string $component): string
{
    return str_contains($component, '/')
        ? resource_path('js/modules/'.Str::before($component, '/').'/pages/'.Str::after($component, '/').'.tsx')
        : resource_path('js/core/pages/'.$component.'.tsx');
}

it('has a file for every page a controller renders', function (string $component): void {
    expect(pageFileFor($component))->toBeFile();
})->with([
    'auth/login',
    'auth/change-password',
    'dashboard/index',
    'user/index',
    'role/index',
    'settings/index',
    'settings/general/index',
    'log/index',
    'export/index',
    'guide/index',
]);

it('renders the login page from the auth module', function (): void {
    $this->get('/login')
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('auth/login'));
});

it('sends the site root on to the dashboard, and a guest on to login', function (): void {
    $this->get('/')->assertRedirect('/dashboard');

    $this->get('/dashboard')->assertRedirect('/login');
});

it('renders module pages under their module directory', function (): void {
    app(SyncPermissions::class)();

    $role = Role::query()->create(['name' => 'viewer', 'guard_name' => 'web']);
    $role->syncPermissions(['user.view']);

    $user = User::factory()->create()->assignRole($role);

    $this->actingAs($user)
        ->get('/users')
        ->assertInertia(fn ($page) => $page->component('user/index'));
});

it('no longer keeps pages in the pre-module location', function (): void {
    // resources/js/pages was the Laravel default; pages now live with their
    // module. Recreating it would split page files across two conventions.
    expect(resource_path('js/pages'))->not->toBeDirectory();
});
