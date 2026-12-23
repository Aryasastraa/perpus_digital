<?php

declare(strict_types=1);

namespace App\Core\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

final class MakeModuleCommand extends Command
{
    protected $signature = 'make:module
        {name : Studly name of the module, e.g. JobVacancy}
        {--group=General : Group heading in the role builder UI}';

    protected $description = 'Scaffold a new module with its directories, Module.php and routes';

    /**
     * Directories every module gets, whether or not it uses them right away.
     * A consistent shape is what keeps modules readable.
     *
     * @var list<string>
     */
    private const DIRECTORIES = [
        'Http/Controllers',
        'Http/Requests',
        'Http/Resources',
        'Models',
        'Policies',
        'Services',
        'Routes',
    ];

    public function handle(Filesystem $files): int
    {
        $studly = Str::studly($this->argument('name'));
        $key = Str::kebab($studly);
        $path = app_path("Modules/{$studly}");

        if ($files->isDirectory($path)) {
            $this->components->error("Module [{$studly}] already exists at app/Modules/{$studly}.");

            return self::FAILURE;
        }

        foreach (self::DIRECTORIES as $directory) {
            $files->makeDirectory("{$path}/{$directory}", recursive: true);
        }

        $files->put("{$path}/Module.php", $this->moduleClass($studly, $key));
        $files->put("{$path}/Routes/web.php", $this->routesFile($studly, $key));

        // The frontend mirrors the backend module layout one-for-one.
        $frontend = resource_path('js/modules/'.$key);

        foreach (['pages', 'components', 'hooks', 'types'] as $directory) {
            $files->makeDirectory("{$frontend}/{$directory}", recursive: true);
        }

        $this->components->info("Module [{$studly}] created.");
        $this->line("  <fg=gray>backend </> app/Modules/{$studly}");
        $this->line("  <fg=gray>frontend</> resources/js/modules/{$key}");
        $this->newLine();
        $this->components->warn('Run `php artisan module:sync-permissions` to register its permissions.');

        return self::SUCCESS;
    }

    private function moduleClass(string $studly, string $key): string
    {
        $name = Str::headline($studly);
        $group = $this->option('group');

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\\Modules\\{$studly};

        use App\\Core\\Module\\Module as BaseModule;

        final class Module extends BaseModule
        {
            public function key(): string
            {
                return '{$key}';
            }

            public function name(): string
            {
                return '{$name}';
            }

            public function description(): string
            {
                return '';
            }

            public function group(): string
            {
                return '{$group}';
            }

            public function abilities(): array
            {
                return [
                    'view' => 'View {$name}',
                    'create' => 'Create {$name}',
                    'update' => 'Update {$name}',
                    'delete' => 'Delete {$name}',
                ];
            }
        }

        PHP;
    }

    private function routesFile(string $studly, string $key): string
    {
        $plural = Str::plural($key);

        return <<<PHP
        <?php

        declare(strict_types=1);

        use Illuminate\\Support\\Facades\\Route;

        /*
         * {$studly} module — authenticated web routes.
         *
         * Loaded under the ['web', 'auth'] stack by ModuleServiceProvider.
         * Authorize each route with the permissions this module declares.
         */

        Route::prefix('{$plural}')->name('{$plural}.')->group(function (): void {
            // Route::get('/', [Controller::class, 'index'])
            //     ->middleware('can:{$key}.view')
            //     ->name('index');
        });

        PHP;
    }
}
