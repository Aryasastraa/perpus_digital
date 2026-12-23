<?php

declare(strict_types=1);

namespace App\Modules\Export;

use App\Core\Module\Module as BaseModule;

/**
 * Getting data out of the system: query a dataset into a spreadsheet.
 *
 * ⚠️ **One screen, and that is the whole design.** What separates one export
 * from another is configuration, so here it *is* configuration: a `Dataset` says
 * what can be exported, the screen says which columns and conditions, and
 * permission decides which datasets a person sees at all.
 *
 * To add an export, drop a `Dataset` class into `Dataset/Sources/` — see
 * `Dataset/Sources/Users.php`. Datasets are discovered, never registered.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'export';
    }

    public function name(): string
    {
        return 'Export';
    }

    public function description(): string
    {
        return 'Query any dataset into a spreadsheet.';
    }

    public function group(): string
    {
        return 'General';
    }

    /**
     * Below every domain module: Export is a tool used *against* the other
     * modules, not one of them.
     */
    public function order(): int
    {
        return 90;
    }

    public function navigation(): string
    {
        return '/export';
    }

    public function icon(): string
    {
        return 'FileSpreadsheet';
    }

    /**
     * ⚠️ **One ability, not one per dataset.** What a user may export is decided
     * by the permission the dataset itself names — normally the `view`
     * permission of the module the data belongs to. A parallel `export.users`
     * could drift from `user.view`, and then someone barred from seeing users
     * could still export them.
     *
     * ⚠️ `export.run` alone yields a screen with an empty dataset list, and that
     * is correct rather than broken: it grants the screen, not the data.
     */
    public function abilities(): array
    {
        return [
            'run' => 'Export data to a spreadsheet',
        ];
    }
}
