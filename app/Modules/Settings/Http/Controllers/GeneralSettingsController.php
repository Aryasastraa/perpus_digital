<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Modules\Log\LogLevel;
use App\Modules\Settings\Services\SystemSettings;
use App\Modules\Settings\SettingKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The single values: what the system log keeps, and for how long.
 *
 * ⚠️ **Every field shows the default it falls back to.** These were config
 * values, and an empty box has to read as "use the default" rather than as
 * "unset, and who knows what happens" — which is exactly the question an
 * operator has when the number that controls pruning looks blank.
 */
final class GeneralSettingsController extends Controller
{
    public function __construct(
        private readonly SystemSettings $settings,
    ) {}

    public function index(): Response
    {
        $defaults = $this->defaults();

        return Inertia::render('settings/general/index', [
            'values' => [
                'log_level' => $this->settings->enum(
                    SettingKey::LogLevel->value,
                    $defaults['log_level'],
                    array_column(LogLevel::cases(), 'value'),
                ),
                'log_retention_days' => $this->settings->integer(
                    SettingKey::LogRetentionDays->value,
                    $defaults['log_retention_days'],
                ),
            ],

            'defaults' => $defaults,
            'levels' => LogLevel::options(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'log_level' => ['required', 'string', 'in:'.implode(',', array_column(LogLevel::cases(), 'value'))],

            /*
             * ⚠️ At least a day. Zero would mean `system-log:prune` deletes
             * every row it can see on its next run — the command already
             * refuses it, and refusing it here is what stops somebody saving a
             * number that only fails later, on a schedule, with no one watching.
             */
            'log_retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
        ]);

        $by = $request->user()?->getAuthIdentifier();

        foreach ([
            SettingKey::LogLevel->value => (string) $validated['log_level'],
            SettingKey::LogRetentionDays->value => (string) $validated['log_retention_days'],
        ] as $key => $value) {
            $this->settings->set($key, $value, $by);
        }

        return back()->with('status', 'Settings saved.');
    }

    /**
     * What each value falls back to when nothing is saved.
     *
     * ⚠️ Read from config rather than repeated here, so the screen shows the
     * number the code would actually use — two lists would drift, and the one
     * that drifted would be the one staff read.
     *
     * @return array{log_level: string, log_retention_days: int}
     */
    private function defaults(): array
    {
        return [
            'log_level' => (string) config('system-log.level', LogLevel::Warning->value),
            'log_retention_days' => (int) config('system-log.retention_days', 90),
        ];
    }
}
