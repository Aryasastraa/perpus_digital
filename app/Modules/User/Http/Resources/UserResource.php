<?php

declare(strict_types=1);

namespace App\Modules\User\Http\Resources;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
final class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'should_change_password' => $this->should_change_password,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),

            // whenLoaded, not a lazy relation call: the alternative is a
            // query per row, which is what the old Resources did.
            'roles' => $this->whenLoaded(
                'roles',
                fn () => $this->roles
                    ->map(fn (Model $role): array => [
                        'id' => $role->getAttribute('id'),
                        'name' => $role->getAttribute('name'),
                    ])
                    ->values(),
            ),
        ];
    }
}
