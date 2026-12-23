<?php

/*
|--------------------------------------------------------------------------
| Seed data
|--------------------------------------------------------------------------
|
| Read by `DatabaseSeeder`. Kept in config rather than read with `env()` in the
| seeder, because `env()` returns null outside `config/` once the configuration
| is cached.
|
| `admin.password` empty means "generate a random one and print it once".
|
*/

return [
    'admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Administrator'),
        'email' => env('SEED_ADMIN_EMAIL', 'admin@example.com'),
        'password' => env('SEED_ADMIN_PASSWORD', ''),
    ],
];
