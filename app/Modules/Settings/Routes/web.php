<?php

declare(strict_types=1);

use App\Modules\Settings\Http\Controllers\GeneralSettingsController;
use App\Modules\Settings\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

/*
 * The way in to every settings screen, and the target of the "Settings" crumb
 * each of them draws. Declared before the prefixed groups so it is plainly the
 * root of this module.
 */
Route::get('/settings', [SettingsController::class, 'index'])
    ->middleware('can:settings.view')
    ->name('settings.index');

/*
 * ⚠️ One screen for the single values, not a route per value: they are a few
 * numbers between them, and a page apiece would be more navigation than setting.
 */
Route::prefix('settings/general')
    ->name('settings.general.')
    ->group(function (): void {
        Route::get('/', [GeneralSettingsController::class, 'index'])
            ->middleware('can:settings.view')
            ->name('index');

        Route::post('/', [GeneralSettingsController::class, 'update'])
            ->middleware('can:settings.update')
            ->name('update');
    });
