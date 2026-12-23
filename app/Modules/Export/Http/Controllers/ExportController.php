<?php

declare(strict_types=1);

namespace App\Modules\Export\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Modules\Export\Dataset\Dataset;
use App\Modules\Export\Dataset\DatasetRegistry;
use App\Modules\Export\Dataset\Field;
use App\Modules\Export\Exceptions\ExportTooLarge;
use App\Modules\Export\Http\Requests\RunExportRequest;
use App\Modules\Export\Services\ExportRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The one export screen.
 *
 * ⚠️ Every action resolves its dataset through `DatasetRegistry::find`, which
 * returns null for anything the user may not reach — and null becomes a 404,
 * not a 403. "Forbidden" would confirm the dataset exists.
 */
final class ExportController extends Controller
{
    public function __construct(
        private readonly DatasetRegistry $datasets,
        private readonly ExportRunner $runner,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('export/index', [
            // Grouped in the dropdown by the owning module's group, so people
            // never see a heading for data they cannot reach.
            'datasets' => $this->datasets->for($request->user())
                ->map(fn (Dataset $d): array => [
                    'key' => $d->key(),
                    'label' => $d->label(),
                    'group' => $d->group(),
                ])
                ->values()->all(),
            'limits' => [
                'maxRows' => ExportRunner::MAX_ROWS,
                'previewRows' => ExportRunner::PREVIEW_ROWS,
            ],
        ]);
    }

    /** The columns one dataset offers this user. */
    public function fields(Request $request, string $dataset): JsonResponse
    {
        $found = $this->dataset($request, $dataset);

        return response()->json([
            'fields' => array_values(array_map(
                fn (Field $f): array => $f->toArray(),
                $found->fieldsFor($request->user()),
            )),
        ]);
    }

    /**
     * Values an enum or relation field may be filtered by.
     *
     * ⚠️ Never typed by the user, and never unfiltered: the field builds this
     * list itself, so nobody can read names out of reach by opening a filter
     * dropdown.
     */
    public function options(Request $request, string $dataset, string $field): JsonResponse
    {
        $found = $this->dataset($request, $dataset);
        $fields = $found->fieldsFor($request->user());

        abort_if(! isset($fields[$field]), 404);

        return response()->json([
            'options' => $fields[$field]->options($request->user()),
        ]);
    }

    public function preview(RunExportRequest $request, string $dataset): JsonResponse
    {
        $found = $this->dataset($request, $dataset);

        return response()->json($this->runner->preview(
            $found,
            $request->user(),
            $request->conditions($found),
            $request->columns($found),
        ));
    }

    public function download(RunExportRequest $request, string $dataset): HttpResponse
    {
        $found = $this->dataset($request, $dataset);

        return $this->guarded(fn (): HttpResponse => $this->runner->spreadsheet(
            $found,
            $request->user(),
            $request->conditions($found),
            $request->columns($found),
        ));
    }

    private function dataset(Request $request, string $key): Dataset
    {
        return $this->datasets->find($key, $request->user()) ?? abort(404);
    }

    /**
     * ⚠️ A refused export comes back as a validation error on the conditions,
     * where the user can act on it — the message names the row count and says
     * to narrow the query. A 500 would say only that something broke.
     *
     * @param  \Closure(): HttpResponse  $run
     */
    private function guarded(\Closure $run): HttpResponse
    {
        try {
            return $run();
        } catch (ExportTooLarge $e) {
            throw ValidationException::withMessages(['conditions' => $e->getMessage()]);
        }
    }
}
