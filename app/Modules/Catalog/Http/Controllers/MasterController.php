<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Http\Controllers\Controller;
use App\Modules\Catalog\MasterType;
use App\Modules\Catalog\Models\MasterRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One screen for every master list, see {@see MasterType}.
 */
final class MasterController extends Controller
{
    public function index(Request $request, MasterType $type): Response
    {
        $perPage = min(max($request->integer('per_page', 10), 1), 100);
        $search = $request->string('search')->toString();

        $records = $type->model()::query()
            ->withCount('usage')
            ->when(
                $search,
                fn (Builder $query) => $query->where('name', 'like', "%{$search}%"),
            )
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (MasterRecord $record): array => [
                'id' => $record->id,
                'name' => $record->name,
                'usage_count' => (int) $record->getAttribute('usage_count'),
            ]);

        return Inertia::render('catalog/master', [
            'type' => $type->value,
            'types' => array_map(
                fn (MasterType $case): array => ['key' => $case->value, 'label' => $case->label()],
                MasterType::cases(),
            ),
            // The table component reads the shape a Resource collection sends.
            'records' => [
                'data' => $records->items(),
                'links' => [
                    'first' => $records->url(1),
                    'last' => $records->url($records->lastPage()),
                    'prev' => $records->previousPageUrl(),
                    'next' => $records->nextPageUrl(),
                ],
                'meta' => [
                    'current_page' => $records->currentPage(),
                    'last_page' => $records->lastPage(),
                    'from' => $records->firstItem(),
                    'to' => $records->lastItem(),
                    'total' => $records->total(),
                    'per_page' => $records->perPage(),
                ],
            ],
            'filters' => [...$request->only('search'), 'per_page' => $perPage],
        ]);
    }

    public function store(Request $request, MasterType $type): RedirectResponse
    {
        $type->model()::query()->create($this->validated($request, $type));

        return back()->with('status', "{$type->label()} ditambahkan.");
    }

    public function update(Request $request, MasterType $type, int $id): RedirectResponse
    {
        $record = $type->model()::query()->findOrFail($id);
        $record->update($this->validated($request, $type, $record->id));

        return back()->with('status', "{$type->label()} diperbarui.");
    }

    public function destroy(MasterType $type, int $id): RedirectResponse
    {
        $record = $type->model()::query()->findOrFail($id);

        if ($record->usage()->exists()) {
            return back()->withErrors(['master' => "{$record->name} masih dipakai, jadi tidak bisa dihapus."]);
        }

        $record->delete();

        return back()->with('status', "{$type->label()} dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, MasterType $type, ?int $ignore = null): array
    {
        return $request->validate(
            [
                'name' => [
                    'required', 'string', 'max:150',
                    Rule::unique($type->table(), 'name')->ignore($ignore),
                ],
            ],
            attributes: ['name' => 'nama'],
        );
    }
}
