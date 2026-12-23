<?php

namespace App\Providers;

use App\Core\Inertia\ModulePageFinder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Overrides Inertia's stock FileViewFinder, which assumes every page
        // sits directly under a flat root. Ours are nested inside their module.
        $this->app->bind('inertia.view-finder', fn ($app): ModulePageFinder => new ModulePageFinder(
            $app['files'],
            $app['config']->get('inertia.pages.extensions'),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     *
     * Named rate limiters (`RateLimiter::for(...)`) belong here too: declare
     * one per public endpoint and attach it with `throttle:name` on the route.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
