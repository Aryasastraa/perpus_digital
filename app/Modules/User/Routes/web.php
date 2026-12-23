<?php

declare(strict_types=1);

use App\Modules\User\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
 * User module — authenticated web routes.
 *
 * Loaded under the ['web', 'auth'] stack by ModuleServiceProvider.
 *
 * Note the role endpoint: it is guarded by `user.assign-role`, not by
 * `user.update`. Correcting someone's name and handing them a role are
 * different powers, so they are different permissions.
 */

Route::prefix('users')->name('users.')->group(function (): void {
    Route::get('/', [UserController::class, 'index'])
        ->middleware('can:user.view')
        ->name('index');

    Route::get('/create', [UserController::class, 'create'])
        ->middleware('can:user.create')
        ->name('create');

    Route::post('/', [UserController::class, 'store'])
        ->middleware('can:user.create')
        ->name('store');

    Route::get('/{user}', [UserController::class, 'show'])
        ->middleware('can:user.view')
        ->name('show');

    Route::get('/{user}/edit', [UserController::class, 'edit'])
        ->middleware('can:user.update')
        ->name('edit');

    Route::put('/{user}', [UserController::class, 'update'])
        ->middleware('can:user.update')
        ->name('update');

    Route::put('/{user}/roles', [UserController::class, 'assignRoles'])
        ->middleware('can:user.assign-role')
        ->name('roles.update');

    Route::delete('/{user}', [UserController::class, 'destroy'])
        ->middleware('can:user.delete')
        ->name('destroy');
});
