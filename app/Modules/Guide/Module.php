<?php

declare(strict_types=1);

namespace App\Modules\Guide;

use App\Core\Module\Module as BaseModule;

/**
 * The in-app guide: a tour of each screen, and a page explaining every feature.
 *
 * ⚠️ No abilities, like Auth. Every signed-in user is owed an explanation of the
 * screens they can already open, so gating it would only hide help from the
 * people least likely to know where to ask. Its sidebar entry is therefore
 * added by the frontend, like Dashboard's — a module's own entry only appears
 * to users holding one of its permissions.
 */
final class Module extends BaseModule
{
    public function key(): string
    {
        return 'guide';
    }

    public function name(): string
    {
        return 'Guide';
    }

    public function description(): string
    {
        return 'Guided tours of each screen, and what every feature is for.';
    }

    public function group(): string
    {
        return 'System';
    }

    public function abilities(): array
    {
        return [];
    }
}
