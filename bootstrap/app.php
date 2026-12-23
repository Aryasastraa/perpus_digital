<?php

use App\Core\Http\Middleware\HandleInertiaRequests;
use App\Core\Http\Middleware\RequirePasswordChange;
use App\Core\Http\Middleware\ShareModuleAccess;
use App\Modules\Log\Http\Middleware\RecordFailedRequests;
use App\Modules\Log\LogEvent;
use App\Modules\Log\Services\SystemLogger;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            ShareModuleAccess::class,
            // ⚠️ After the two above, so the redirect it issues still carries
            // the shared props — an Inertia response assembled without them
            // renders a page whose layout has no user and no navigation.
            RequirePasswordChange::class,
            AddLinkHeadersForPreloadedAssets::class,
            // ⚠️ Last, so it sees the status every middleware above it may have
            // set — a redirect from RequirePasswordChange included.
            RecordFailedRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * ⚠️ `report`, not `render`: this records the exception and lets
         * Laravel carry on reporting it as it would have. Returning anything
         * here would replace the error page as a side effect of logging.
         *
         * ⚠️ HTTP exceptions are skipped — a 404 or a 403 is already recorded
         * by `RecordFailedRequests` with its status, and recording it twice
         * would double every refused request on the screen.
         */
        $exceptions->report(function (Throwable $exception): void {
            if ($exception instanceof HttpExceptionInterface) {
                return;
            }

            app(SystemLogger::class)->error(
                LogEvent::Exception,
                class_basename($exception).': '.$exception->getMessage(),
                [
                    'exception' => $exception::class,
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                ],
            );
        });
    })->create();
