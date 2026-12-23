<?php

declare(strict_types=1);

namespace App\Modules\Log;

use App\Modules\Log\Console\PruneSystemLogsCommand;
use App\Modules\Log\Services\RecordsDataChanges;
use App\Modules\Log\Services\SystemLogger;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the automatic writers.
 *
 * ⚠️ **A provider of its own, not lines added to `AppServiceProvider`.** The
 * module owns its wiring, so turning the log off is deleting one entry in
 * `bootstrap/providers.php` rather than unpicking four unrelated hooks from a
 * file every other feature also edits.
 */
final class LogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SystemLogger::class);
    }

    public function boot(): void
    {
        $this->recordDataChanges();
        $this->recordAuthentication();

        if ($this->app->runningInConsole()) {
            $this->commands([PruneSystemLogsCommand::class]);
        }
    }

    /**
     * ⚠️ **Eloquent's global events, not `Model::observe()`.** An observer has
     * to be attached to a concrete model — `Model` itself is abstract, and
     * `observe()` on it fails at boot — so covering every model that way means
     * listing them, which is the list this module exists not to keep. These
     * three events fire for every model in the application, including ones
     * written after today.
     */
    private function recordDataChanges(): void
    {
        $recorder = fn (string $action): callable => function (string $event, array $models) use ($action): void {
            foreach ($models as $model) {
                if ($model instanceof Model) {
                    $this->app->make(RecordsDataChanges::class)->{$action}($model);
                }
            }
        };

        Event::listen('eloquent.created: *', $recorder('created'));
        Event::listen('eloquent.updated: *', $recorder('updated'));
        Event::listen('eloquent.deleted: *', $recorder('deleted'));
    }

    /**
     * ⚠️ A failed sign-in is a `warning`, so it survives the production
     * threshold. It is the one authentication event an administrator goes
     * looking for, and recording it at `info` beside the successful ones would
     * hide it on exactly the environment where it matters.
     */
    private function recordAuthentication(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            $this->logger()->info(LogEvent::Auth, 'Signed in', [
                'user_id' => $event->user->getAuthIdentifier(),
            ]);
        });

        Event::listen(Logout::class, function (Logout $event): void {
            $this->logger()->info(LogEvent::Auth, 'Signed out', [
                'user_id' => $event->user->getAuthIdentifier(),
            ]);
        });

        Event::listen(Failed::class, function (Failed $event): void {
            /*
             * ⚠️ The email is kept and the password is not — not even its
             * length. Which account somebody is trying is the thing being
             * investigated; what they typed at it is a credential that may well
             * be a real password for some other account.
             */
            $this->logger()->warning(LogEvent::Auth, 'Failed sign-in attempt', [
                'email' => $event->credentials['email'] ?? null,
            ]);
        });
    }

    private function logger(): SystemLogger
    {
        return $this->app->make(SystemLogger::class);
    }
}
