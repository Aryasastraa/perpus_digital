<?php

declare(strict_types=1);

namespace App\Core\Module;

use App\Core\Console\ListModulesCommand;
use App\Core\Console\MakeModuleCommand;
use App\Core\Console\SyncPermissionsCommand;
use App\Core\Dashboard\DashboardWidget;
use App\Core\Dashboard\WidgetRegistry;
use App\Modules\Export\Dataset\Dataset;
use App\Modules\Export\Dataset\DatasetRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use SplFileInfo;
use Symfony\Component\Finder\Finder;

/**
 * Discovers every module under app/Modules and wires it into the app.
 *
 * Discovery is convention-based: a module is any directory in app/Modules
 * containing a `Module.php` that extends the base Module class. Nothing has
 * to be listed in config — dropping in a directory is enough.
 */
final class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class, function (): ModuleRegistry {
            $registry = new ModuleRegistry;

            foreach ($this->discover() as $module) {
                $registry->register($module);
            }

            return $registry;
        });

        // ⚠️ Widgets are discovered the same way modules are, and for the same
        // reason: a dashboard panel must not require a second registration
        // somewhere else, or forgetting it fails silently.
        $this->app->singleton(WidgetRegistry::class, function (): WidgetRegistry {
            $registry = new WidgetRegistry;

            foreach ($this->discoverWidgets() as $widget) {
                $registry->register($widget);
            }

            return $registry;
        });

        // ⚠️ Discovered the same way, and for the same reason: a
        // dataset listed in a central file would be forgotten exactly once, and
        // the export would simply not offer it — no error, no clue.
        $this->app->singleton(DatasetRegistry::class, function (): DatasetRegistry {
            $registry = new DatasetRegistry;

            foreach ($this->discoverDatasets() as $dataset) {
                $registry->register($dataset);
            }

            return $registry;
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ListModulesCommand::class,
                MakeModuleCommand::class,
                SyncPermissionsCommand::class,
            ]);

            // ⚠️ Discovered the same way modules, widgets and datasets are, and
            // for the same reason: a command listed in a
            // central file is the one that gets forgotten, and a command that
            // was never registered fails as "command is not defined" — which
            // reads like a typo rather than a missing registration.
            $this->commands($this->discoverCommands());
        }

        $registry = $this->app->make(ModuleRegistry::class);

        foreach ($registry->enabled() as $module) {
            $this->bootModule($module);
        }
    }

    /**
     * Instantiate the Module class of every directory under app/Modules.
     *
     * @return list<Module>
     */
    private function discover(): array
    {
        $path = app_path('Modules');

        if (! is_dir($path)) {
            return [];
        }

        $modules = [];

        $files = Finder::create()
            ->files()
            ->in($path)
            ->depth(1)
            ->name('Module.php');

        foreach ($files as $file) {
            $class = $this->classFromPath($file);

            if (is_subclass_of($class, Module::class)) {
                $modules[] = new $class;
            }
        }

        return $modules;
    }

    /**
     * Instantiate every widget class under app/Modules/*\/Dashboard.
     *
     * ⚠️ Widgets live in the module that owns their numbers, so this sweeps
     * every module rather than one central directory. That placement is what
     * stops a central `DashboardService` from growing: it would be the single
     * file that had to know how every module counted things.
     *
     * @return list<DashboardWidget>
     */
    private function discoverWidgets(): array
    {
        $path = app_path('Modules');

        if (! is_dir($path)) {
            return [];
        }

        $widgets = [];

        $files = Finder::create()
            ->files()
            ->in($path)
            ->path('/Dashboard\//')
            ->name('*Widget.php');

        foreach ($files as $file) {
            $class = $this->classFromPath($file);

            // `is_subclass_of` also rejects the abstract base itself, so an
            // intermediate abstract widget shared by a module is safe to keep
            // alongside its concrete ones.
            if (is_subclass_of($class, DashboardWidget::class)
                && ! (new \ReflectionClass($class))->isAbstract()) {
                $widgets[] = $this->app->make($class);
            }
        }

        return $widgets;
    }

    /**
     * Instantiate every dataset class under app/Modules/Export/Dataset.
     *
     * @return list<Dataset>
     */
    private function discoverDatasets(): array
    {
        $path = app_path('Modules/Export/Dataset');

        if (! is_dir($path)) {
            return [];
        }

        $datasets = [];

        foreach (Finder::create()->files()->in($path)->name('*.php') as $file) {
            $class = $this->classFromPath($file);

            if (is_subclass_of($class, Dataset::class)
                && ! (new \ReflectionClass($class))->isAbstract()) {
                $datasets[] = $this->app->make($class);
            }
        }

        return $datasets;
    }

    /**
     * Every command class under app/Modules/*\/Console.
     *
     * @return list<class-string>
     */
    private function discoverCommands(): array
    {
        $path = app_path('Modules');

        if (! is_dir($path)) {
            return [];
        }

        $commands = [];

        $files = Finder::create()
            ->files()
            ->in($path)
            ->path('/Console\//')
            ->name('*Command.php');

        foreach ($files as $file) {
            $class = $this->classFromPath($file);

            if (is_subclass_of($class, Command::class)
                && ! (new \ReflectionClass($class))->isAbstract()) {
                $commands[] = $class;
            }
        }

        return $commands;
    }

    /**
     * Map app/Modules/User/Module.php to App\Modules\User\Module.
     *
     * @return class-string
     */
    private function classFromPath(SplFileInfo $file): string
    {
        $relative = str_replace(
            [app_path().DIRECTORY_SEPARATOR, '.php'],
            '',
            $file->getRealPath(),
        );

        /** @var class-string */
        return 'App\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
    }

    /**
     * Register a single module's routes and migrations.
     */
    private function bootModule(Module $module): void
    {
        $directory = $this->directoryFor($module);

        $this->loadRoutes($directory);

        $migrations = $directory.'/Database/Migrations';

        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    /**
     * Load a module's route files, each under its matching middleware stack.
     *
     * Routes/web.php   -> web middleware, requires auth
     * Routes/guest.php -> web middleware, public
     * Routes/api.php   -> api middleware, prefixed /api
     */
    private function loadRoutes(string $directory): void
    {
        $web = $directory.'/Routes/web.php';

        if (is_file($web)) {
            Route::middleware(['web', 'auth'])->group($web);
        }

        $guest = $directory.'/Routes/guest.php';

        if (is_file($guest)) {
            Route::middleware('web')->group($guest);
        }

        $api = $directory.'/Routes/api.php';

        if (is_file($api)) {
            Route::middleware('api')->prefix('api')->group($api);
        }
    }

    /**
     * Absolute path to the directory holding this module's Module.php.
     */
    private function directoryFor(Module $module): string
    {
        $reflection = new \ReflectionClass($module);

        return dirname((string) $reflection->getFileName());
    }
}
