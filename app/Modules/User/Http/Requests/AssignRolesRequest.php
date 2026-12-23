<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Requests;

use App\Core\Permission\GrantableRoles;
use App\Core\Permission\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class AssignRolesRequest extends FormRequest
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
        return [
            // `present` and not `required`: sending an empty array is how you
            // strip every role from an account.
            'roles' => ['present', 'array'],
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

                if ($actor === null) {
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
