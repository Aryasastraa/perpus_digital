<?php

declare(strict_types=1);

use App\Modules\Log\LogLevel;

return [

    /*
    |--------------------------------------------------------------------------
    | Minimum level recorded
    |--------------------------------------------------------------------------
    |
    | Rows below this level are dropped before they are written. Production
    | keeps warnings and errors only: `info` is the level that records every
    | data change on the system, so at production volume it is both the bulk of
    | the table and the part nobody reads after the fact.
    |
    | ⚠️ Resolved from APP_ENV rather than read straight from one variable, so a
    | production deploy is safe by default — a server that never sets
    | SYSTEM_LOG_LEVEL still gets the production threshold rather than the
    | permissive one. SYSTEM_LOG_LEVEL overrides it where a specific box needs
    | something else, which is what makes a temporary raise on production
    | possible without a code change.
    |
    */

    'level' => env('SYSTEM_LOG_LEVEL', env('APP_ENV') === 'production'
        ? LogLevel::Warning->value
        : LogLevel::Info->value),

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | How many days a row is kept by `system-log:prune`. A log nobody prunes is
    | a table that grows until it is the largest in the database and then has to
    | be truncated in a hurry — which loses the recent rows along with the old.
    |
    */

    'retention_days' => (int) env('SYSTEM_LOG_RETENTION_DAYS', 90),

    /*
    |--------------------------------------------------------------------------
    | Request paths never recorded
    |--------------------------------------------------------------------------
    |
    | ⚠️ The log screen itself is here. Reading the log writes a row about
    | reading the log, and each read then shows the previous one — the table
    | fills with its own reflection.
    |
    */

    'except' => [
        'system-logs',
        'system-logs/*',
        'up',
        'build/*',
        'storage/*',
    ],

];
