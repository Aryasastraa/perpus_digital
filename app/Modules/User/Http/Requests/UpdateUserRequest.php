<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use App\Core\Permission\GrantableRoles;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

final class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes', 'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')
                    ->ignore($user->id)
                    ->whereNull('deleted_at'),
            ],
            'password' => ['nullable', 'string', Password::defaults()],

            // Optional: absent leaves roles alone, an empty array strips them.
            'roles' => ['sometimes', 'present', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(GrantableRoles $grantable): array
    {
        return [
            function (Validator $validator) use ($grantable): void {
                $actor = $this->user();

                if ($actor === null || ! $this->has('roles')) {
                    return;
                }

                if (! $actor->can('user.assign-role')) {
                    $validator->errors()->add('roles', 'You do not have permission to assign roles.');

                    return;
                }

                /** @var User $user */
                $user = $this->route('user');

                // Only roles being added are checked. Keeping a role the
                // account already holds grants nothing, and checking it would
                // block every other edit to that account.
                $added = array_values(array_diff(
                    (array) $this->input('roles', []),
                    $user->roles->pluck('name')->all(),
                ));

                foreach ($grantable->ungrantable($actor, $added) as $role) {
                    $validator->errors()->add('roles', sprintf(
                        'You cannot grant the role [%s]: it holds permissions you do not hold yourself (%s).',
                        $role->name,
                        $grantable->beyond($actor, $role)->implode(', '),
                    ));
                }
            },
        ];
    }
}
