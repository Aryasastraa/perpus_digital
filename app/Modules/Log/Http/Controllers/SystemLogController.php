<?php

declare(strict_types=1);

namespace App\Modules\Log\Http\Controllers;

use App\Core\Database\SortRequest;
use App\Core\Http\Controllers\Controller;
use App\Modules\Log\Http\Resources\SystemLogResource;
use App\Modules\Log\LogEvent;
use App\Modules\Log\LogLevel;
use App\Modules\Log\Services\SystemLogger;
use App\Modules\Log\Services\SystemLogQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The log screen. Read-only — see `Module` for why there is no write side.
 */
final class SystemLogController extends Controller
{
    public function __construct(
        private readonly SystemLogQuery $logs,
        private readonly SystemLogger $logger,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $sort = SortRequest::fromRequest($request);

        $logs = $this->logs->paginate([
            'search' => $request->string('search')->toString() ?: null,
            'level' => $request->string('level')->toString() ?: null,
            'event' => $request->string('event')->toString() ?: null,
            'module' => $request->string('module')->toString() ?: null,
            'from' => $request->string('from')->toString() ?: null,
            'until' => $request->string('until')->toString() ?: null,
        ], $perPage, $sort);

        return Inertia::render('log/index', [
            'logs' => SystemLogResource::collection($logs),
            'filters' => [
                ...$request->only('search', 'level', 'event', 'module', 'from', 'until'),
                'per_page' => $perPage,
                ...$sort->toFilters(SystemLogQuery::SORTABLE),
            ],
            'levels' => LogLevel::options(),
            'events' => LogEvent::options(),
            'modules' => $this->logs->modules(),

            /*
             * ⚠️ Sent to the page so the screen can say what it is *not*
             * showing. On production `info` is dropped, and a reader who does
             * not know that reads an empty Info filter as "nothing happened"
             * rather than "this environment does not record that".
             */
            'threshold' => [
                'level' => $this->logger->threshold()->value,
                'label' => $this->logger->threshold()->label(),
                'environment' => app()->environment(),
            ],
        ]);
    }
}
