<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use App\Core\Permission\GrantableRoles;
use App\Core\Permission\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

final class StoreUserRequest extends FormRequest
{
    /**
     * The route already carries `can:user.create`. Repeating it here would
     * be a second place to keep in sync, not a second layer of safety.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],

            // Unique among accounts that still exist. A soft-deleted account
            // must not keep its address reserved forever.
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'password' => ['nullable', 'string', Password::defaults()],
            'roles' => ['array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
        ];
    }

    /**
     * Creating an account is a different power from deciding what it may do.
     * Someone with `user.create` alone gets an account with no roles at all.
     *
     * @return list<callable>
     */
    public function after(GrantableRoles $grantable): array
    {
        return [
            function (Validator $validator) use ($grantable): void {
                $actor = $this->user();

                if ($actor === null || $this->input('roles', []) === []) {
                    return;
                }

                if (! $actor->can('user.assign-role')) {
                    $validator->errors()->add(
                        'roles',
                        'You do not have permission to assign roles.',
                    );

                    return;
                }

                /** @var list<string> $names */
                $names = array_values((array) $this->input('roles', []));

                foreach ($grantable->ungrantable($actor, $names) as $role) {
                    /** @var Role $role */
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
