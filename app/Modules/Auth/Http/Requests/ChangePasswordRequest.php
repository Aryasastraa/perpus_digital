<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * The password an account picks for itself on first sign-in.
 */
final class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            /*
             * ⚠️ The current password is required even though the session is
             * already authenticated. The whole premise of this screen is that
             * somebody else knows this password — so an unattended session is
             * exactly the case to defend against, and it is the one place
             * where proving it again is not a formality.
             */
            'current_password' => ['required', 'string', 'current_password'],

            /*
             * `Password::defaults()`, the same rule the User module applies, so
             * an account cannot end up holding a password the admin screens
             * would have refused.
             */
            'password' => ['required', 'string', 'confirmed', Password::defaults(), 'different:current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.current_password' => 'The password you were given is incorrect.',
            'password.different' => 'Pick a password different from the one you were given.',
        ];
    }
}
