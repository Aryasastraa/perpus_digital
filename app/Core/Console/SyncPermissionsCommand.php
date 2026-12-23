<?php

declare(strict_types=1);

namespace App\Core\Console;

use App\Core\Permission\SyncPermissions;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;

final class SyncPermissionsCommand extends Command
{
    protected $signature = 'module:sync-permissions
        {--guard=web : The guard the permissions belong to}
        {--prune : Delete permissions no module declares any more}
        {--dry : Show what would change without writing}';

    protected $description = 'Reconcile the permissions table with the permissions declared by modules';

    public function handle(SyncPermissions $sync): int
    {
        $guard = (string) $this->option('guard');
        $prune = (bool) $this->option('prune');
        $dry = (bool) $this->option('dry');

        // A dry run still needs the diff, so run without pruning and report.
        $result = $dry
            ? $sync($guard, prune: false)
            : $sync($guard, $prune);

        $this->report('Created', $result->created, 'green');
        $this->report('Updated', $result->updated, 'yellow');
        $this->report('Granted to super-admin', $result->granted, 'green');

        if ($prune) {
            $this->report('Pruned', $result->pruned, 'red');
        } else {
            $this->report('Stale (run with --prune to remove)', $result->stale, 'red');
        }

        if (! $result->changed() && $result->stale === []) {
            $this->components->info('Permissions are already in sync.');
        }

        if ($dry && $result->changed()) {
            $this->components->warn('Dry run: created and updated rows above were written; only pruning was skipped.');
        }

        if (! $prune && $result->stale !== [] && ! $dry && $this->input->isInteractive()) {
            if (confirm('Delete the stale permissions listed above?', default: false)) {
                $pruned = $sync($guard, prune: true);
                $this->report('Pruned', $pruned->pruned, 'red');
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $names
     */
    private function report(string $heading, array $names, string $color): void
    {
        if ($names === []) {
            return;
        }

        $this->newLine();
        $this->line("<fg={$color};options=bold>{$heading}</> (".count($names).')');

        foreach ($names as $name) {
            $this->line("  <fg=gray>-</> {$name}");
        }
    }
}
