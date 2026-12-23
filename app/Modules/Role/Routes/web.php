<?php

declare(strict_types=1);

use App\Modules\Role\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

/*
 * Role module — authenticated web routes.
 *
 * Loaded under the ['web', 'auth'] stack by ModuleServiceProvider.
 *
 * There is no `role.assign` here: handing a role to someone is a User
 * concern (`user.assign-role`), not a Role one. This module only decides
 * what roles exist and what each one grants.
 */

Route::prefix('roles')->name('roles.')->group(function (): void {
    Route::get('/', [RoleController::class, 'index'])
        ->middleware('can:role.view')
        ->name('index');

    Route::get('/permissions', [RoleController::class, 'matrix'])
        ->middleware('can:role.view')
        ->name('permissions');

    Route::get('/create', [RoleController::class, 'create'])
        ->middleware('can:role.create')
        ->name('create');

    Route::post('/', [RoleController::class, 'store'])
        ->middleware('can:role.create')
        ->name('store');

    Route::get('/{role}/edit', [RoleController::class, 'edit'])
        ->middleware('can:role.update')
        ->name('edit');

    Route::put('/{role}', [RoleController::class, 'update'])
        ->middleware('can:role.update')
        ->name('update');

    Route::delete('/{role}', [RoleController::class, 'destroy'])
        ->middleware('can:role.delete')
        ->name('destroy');
});
