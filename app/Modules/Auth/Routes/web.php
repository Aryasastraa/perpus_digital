<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

/*
 * Auth module — routes that need a signed-in session.
 *
 * ⚠️ Deliberately declares **no** `can:` middleware, unlike every other module.
 * Changing your own password is not a permission: an account created five
 * minutes ago holds nothing at all, and it is precisely that account which is
 * being made to come here first.
 *
 * ⚠️ Both routes are named in `RequirePasswordChange::ALLOWED`. Renaming one
 * without the other traps the user in a redirect to a screen they may not
 * open — the middleware would bounce them off the very page it sent them to.
 */

Route::get('/password/change', [LoginController::class, 'showChangePassword'])
    ->name('password.change');

Route::put('/password/change', [LoginController::class, 'changePassword'])
    ->name('password.update');
