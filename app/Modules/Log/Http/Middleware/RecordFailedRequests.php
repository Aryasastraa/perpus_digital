<?php

declare(strict_types=1);

namespace App\Modules\Log\Http\Middleware;

use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Services\SystemLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records requests that ended badly.
 *
 * ⚠️ **Only 4xx and 5xx.** A row per successful request is a table that grows
 * by every page view and tells nobody anything — the questions this screen
 * exists to answer are "what is failing" and "who is being refused".
 *
 * ⚠️ 4xx is a `warning` and 5xx an `error`, which is what makes the production
 * threshold useful: a 404 somebody typed is worth keeping but is not a fault,
 * while a 500 is. Filed at one level they could not be told apart on the screen
 * built to tell them apart.
 */
final class RecordFailedRequests
{
    public function __construct(private readonly SystemLogger $logger) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $status = $response->getStatusCode();

        if ($status < 400 || $this->excepted($request)) {
            return $response;
        }

        /*
         * ⚠️ 419 is a warning, not an error, though it looks like one: it is an
         * expired CSRF token, which means somebody left a tab open — common,
         * harmless, and noisy enough to bury real faults if filed as an error.
         */
        $level = $status >= 500 ? LogLevel::Error : LogLevel::Warning;

        /*
         * ⚠️ 403 keeps its own event. "Who was refused, and where" is a
         * question an administrator asks on its own — usually while working out
         * whether a role is missing a permission — and it would be unfindable
         * mixed in with every mistyped URL.
         */
        $event = $status === 403
            ? LogEvent::AccessDenied
            : LogEvent::RequestFailed;

        $this->logger->log(
            $level,
            $event,
            sprintf('%s %s returned %d', $request->method(), '/'.ltrim($request->path(), '/'), $status),
            [],
            $status,
        );

        return $response;
    }

    /**
     * ⚠️ The log screen is excepted, or reading the log writes a row about
     * reading the log — see `config/system-log.php`.
     */
    private function excepted(Request $request): bool
    {
        /** @var list<string> $except */
        $except = config('system-log.except', []);

        return $request->is(...$except);
    }
}
