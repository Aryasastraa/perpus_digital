<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/*
 * The architecture rule: zero role checks in domain code. Access is decided by
 * permissions (`can()`), never by role names, so a role created tomorrow works
 * without a deploy.
 *
 * This test exists because "we decided not to do that" is not a guarantee.
 * A grep in CI is.
 */

/**
 * Every PHP file that carries domain logic.
 *
 * @return list<string>
 */
function domainFiles(): array
{
    $files = Finder::create()
        ->files()
        ->in([app_path(), base_path('routes'), database_path('seeders')])
        ->name('*.php');

    return array_map(
        fn ($file): string => $file->getRealPath(),
        iterator_to_array($files, preserve_keys: false),
    );
}

it('has no hasRole or hasAnyRole call anywhere in domain code', function (): void {
    $offenders = [];

    foreach (domainFiles() as $path) {
        $contents = (string) file_get_contents($path);

        if (preg_match('/->\s*hasRole\s*\(|->\s*hasAnyRole\s*\(|->\s*hasAllRoles\s*\(/', $contents)) {
            $offenders[] = str_replace(base_path().'/', '', $path);
        }
    }

    expect($offenders)->toBe(
        [],
        'Access must be decided by permissions, never by role names. '
            .'If this is a "which rows" question rather than a "may they" '
            .'question, it is a data boundary.',
    );
});

it('guards routes with can: and never with role:', function (): void {
    $offenders = [];

    foreach (domainFiles() as $path) {
        $contents = (string) file_get_contents($path);

        // `role:` and `role_or_permission:` are spatie's role middlewares.
        if (preg_match('/[\'"]role:(?!.*\bcan\b)|[\'"]role_or_permission:/', $contents)) {
            $offenders[] = str_replace(base_path().'/', '', $path);
        }
    }

    expect($offenders)->toBe([], 'Routes are authorized with can:{permission}, not role names.');
});

it('still allows the one legitimate use: seeding the system role', function (): void {
    // RoleSeeder names `super-admin` because it creates it. Naming a role
    // where roles are *defined* is fine; naming one to decide access is not.
    // This test documents the line rather than policing it.
    $seeder = (string) file_get_contents(database_path('seeders/RoleSeeder.php'));

    expect($seeder)->toContain('super-admin')
        ->and($seeder)->not->toContain('hasRole');
});
