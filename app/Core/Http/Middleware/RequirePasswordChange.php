<?php

declare(strict_types=1);

namespace App\Core\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Holds an account on the change-password screen until it picks its own one.
 *
 * ⚠️ Middleware rather than a redirect in `LoginController`. A password set by
 * somebody else is a password two people know, and the check has to hold for
 * the whole session — not just the request that signed in. Enforced at login
 * alone, anyone could type a URL and carry on working with the admin's
 * password still valid, which is precisely the state `should_change_password`
 * exists to end.
 *
 * ⚠️ It grants nothing. The flag says a password must be replaced; it never
 * says what the person may then do, which stays a permission question. An
 * account with no permissions at all still passes through here.
 */
final class RequirePasswordChange
{
    /**
     * Routes that stay reachable while the flag is set.
     *
     * ⚠️ Both the form and its submission, or the screen could be opened and
     * never completed. `logout` is here because someone who cannot finish must
     * still be able to leave — without it the only way out of a half-set-up
     * account is clearing cookies.
     *
     * @var list<string>
     */
    private const ALLOWED = [
        'password.change',
        'password.update',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->should_change_password) {
            return $next($request);
        }

        $name = (string) $request->route()?->getName();

        if (in_array($name, self::ALLOWED, true)) {
            return $next($request);
        }

        /*
         * ⚠️ 409 for a non-Inertia XHR rather than a redirect. Inertia follows
         * redirects and swaps the page, which is what should happen; a bare
         * fetch would follow it too and quietly parse an HTML form as its JSON
         * payload. Saying "conflict" lets the caller fail honestly instead.
         */
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(
                ['message' => 'Your password must be changed before continuing.'],
                Response::HTTP_CONFLICT,
            );
        }

        return redirect()->route('password.change');
    }
}
