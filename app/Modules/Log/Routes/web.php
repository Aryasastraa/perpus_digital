<?php

declare(strict_types=1);

use App\Modules\Log\Http\Controllers\SystemLogController;
use Illuminate\Support\Facades\Route;

/*
 * One route, and no write side: the log is read, never edited. See
 * `Log\Module` for why that is the design rather than an omission.
 */

Route::prefix('system-logs')->name('system-logs.')->group(function (): void {
    Route::get('/', [SystemLogController::class, 'index'])
        ->middleware('can:log.view')
        ->name('index');
});
