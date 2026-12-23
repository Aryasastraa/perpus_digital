<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Core\Http\Middleware\RequirePasswordChange;
use App\Models\User;
use App\Modules\Auth\Http\Requests\ChangePasswordRequest;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\User\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class LoginController extends Controller
{
    /**
     * Resolved from the container rather than reaching into the User
     * module's models directly — the one way modules are allowed to
     * depend on each other.
     */
    public function __construct(
        private readonly UserService $users,
    ) {}

    public function showLogin(): Response
    {
        return Inertia::render('auth/login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();

        if ($user instanceof User) {
            $this->users->recordLogin($user);
        }

        return redirect()->intended($request->getRedirectUrl());
    }

    /**
     * The screen an account is held on until it picks its own password.
     *
     * ⚠️ Reachable with the flag already clear, and deliberately so: it is the
     * ordinary "change my password" screen, and a person who wants a new one
     * should not have to be forced onto it first. Only the *redirect* is
     * conditional, and that lives in {@see RequirePasswordChange}.
     */
    public function showChangePassword(Request $request): Response
    {
        return Inertia::render('auth/change-password', [
            'forced' => (bool) $request->user()->should_change_password,
        ]);
    }

    public function changePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $this->users->changeOwnPassword($user, $request->validated('password'));

        /*
         * ⚠️ The session password hash is refreshed, or Laravel's
         * `AuthenticateSession` sees a hash that no longer matches and logs the
         * user out on the very next request — leaving them at the login screen
         * with a password that did change, which reads as the change failing.
         */
        $request->session()->put('password_hash_web', $user->getAuthPassword());

        return redirect()->intended(route('dashboard'))
            ->with('status', 'Password changed successfully.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Both are required: invalidate drops the session data, regenerating
        // the CSRF token stops the old one being replayed after logout.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
