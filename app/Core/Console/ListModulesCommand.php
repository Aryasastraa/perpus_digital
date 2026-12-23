<?php

declare(strict_types=1);

namespace App\Core\Console;

use App\Core\Module\Module;
use App\Core\Module\ModuleRegistry;
use Illuminate\Console\Command;

final class ListModulesCommand extends Command
{
    protected $signature = 'module:list {--permissions : List each module\'s permissions}';

    protected $description = 'Show every registered module and what it declares';

    public function handle(ModuleRegistry $registry): int
    {
        $modules = $registry->all();

        if ($modules->isEmpty()) {
            $this->components->warn('No modules found in app/Modules.');

            return self::SUCCESS;
        }

        if (! $this->option('permissions')) {
            $this->table(
                ['Key', 'Name', 'Group', 'Permissions', 'Enabled'],
                $modules->map(fn (Module $module): array => [
                    $module->key(),
                    $module->name(),
                    $module->group(),
                    count($module->permissions()),
                    $module->enabled() ? 'yes' : 'no',
                ])->all(),
            );

            return self::SUCCESS;
        }

        foreach ($registry->grouped() as $group => $groupModules) {
            $this->newLine();
            $this->line("<options=bold>{$group}</>");

            foreach ($groupModules as $module) {
                $this->newLine();
                $this->line("  <fg=cyan>{$module->key()}</> <fg=gray>{$module->name()}</>");

                foreach ($module->abilities() as $ability => $label) {
                    $this->line(sprintf(
                        '    <fg=gray>%-40s</> %s',
                        $module->permission($ability),
                        $label,
                    ));
                }
            }
        }

        $this->newLine();

        return self::SUCCESS;
    }
}
