<?php

declare(strict_types=1);

namespace App\Modules\Role\Exceptions;

use App\Core\Permission\Role;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Thrown when a role change is refused on principle rather than on input.
 *
 * Carries a `toValidationException()` so controllers can turn it into the
 * form error the user actually needs to read, without the service knowing
 * anything about HTTP.
 */
final class RoleNotEditable extends RuntimeException
{
    /**
     * @param  string  $field  Which form field the message belongs against.
     */
    private function __construct(
        string $message,
        public readonly string $field = 'role',
    ) {
        parent::__construct($message);
    }

    public static function system(Role $role): self
    {
        return new self(
            "The role [{$role->name}] is defined in code and cannot be changed or removed.",
        );
    }

    /**
     * @param  list<string>  $permissions
     */
    public static function wouldEscalate(array $permissions): self
    {
        return new self(
            'You cannot grant permissions you do not hold yourself: '
                .implode(', ', $permissions).'.',
            field: 'permissions',
        );
    }

    public function toValidationException(): ValidationException
    {
        return ValidationException::withMessages([
            $this->field => $this->getMessage(),
        ]);
    }
}
