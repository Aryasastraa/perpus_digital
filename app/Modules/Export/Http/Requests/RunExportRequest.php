<?php

declare(strict_types=1);

namespace App\Modules\Export\Http\Requests;

use App\Modules\Export\Dataset\Condition;
use App\Modules\Export\Dataset\Dataset;
use App\Modules\Export\Dataset\Field;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Validates one export request against what the user may actually reach.
 *
 * ⚠️ The whitelist is the dataset's own field list, filtered by permission —
 * not an `in:` rule written here. A field the user cannot see is not merely
 * rejected, it was never in the list to begin with, so there is no second place
 * to keep in step.
 */
final class RunExportRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'columns' => ['array'],
            'columns.*' => ['string'],
            'conditions' => ['array', 'max:20'],
            'conditions.*.field' => ['required', 'string'],
            'conditions.*.operator' => ['required', 'string'],
            'conditions.*.value' => ['nullable'],
        ];
    }

    /**
     * @return list<Condition>
     *
     * @throws ValidationException when a clause names something out of reach
     */
    public function conditions(Dataset $dataset): array
    {
        $allowed = $dataset->fieldsFor($this->user());

        try {
            return array_map(
                fn (array $raw): Condition => Condition::fromArray($raw, $allowed),
                array_values($this->input('conditions', [])),
            );
        } catch (InvalidArgumentException $e) {
            // ⚠️ A rejected clause is a 422, never a silently dropped filter.
            // Dropping one widens the result, which is the direction that leaks.
            throw ValidationException::withMessages(['conditions' => $e->getMessage()]);
        }
    }

    /**
     * Columns to write, in the order the user arranged them.
     *
     * ⚠️ Unknown or out-of-reach columns are **ignored**, not refused — the
     * opposite of conditions. A missing column narrows the sheet; a missing
     * condition widens the rows.
     *
     * @return list<Field>
     */
    public function columns(Dataset $dataset): array
    {
        $allowed = $dataset->fieldsFor($this->user());

        $chosen = array_values(array_filter(
            array_map(fn (string $key): ?Field => $allowed[$key] ?? null, $this->input('columns', [])),
        ));

        // Nothing chosen means nothing to write, which is not a sheet. The
        // first few columns are a better answer than an empty file.
        return $chosen === [] ? array_slice(array_values($allowed), 0, 3) : $chosen;
    }
}
