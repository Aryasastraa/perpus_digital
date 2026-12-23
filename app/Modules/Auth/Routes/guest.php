<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Controllers\LoginController;
use Illuminate\Support\Facades\Route;

/*
 * Auth module — routes reachable without an authenticated session.
 *
 * Loaded by ModuleServiceProvider under the ['web'] stack only, so nothing
 * here is behind `auth`. The `guest` middleware bounces users who are
 * already signed in away from the login form.
 */

/*
 * The site root has no page of its own: signed in it lands on the dashboard,
 * signed out the `auth` middleware sends it on to the login form.
 */
Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');
