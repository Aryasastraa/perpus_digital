<?php

declare(strict_types=1);

namespace App\Modules\Log\Http\Resources;

use App\Modules\Log\Models\SystemLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SystemLog
 */
final class SystemLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level' => $this->level->value,
            'level_label' => $this->level->label(),
            'event' => $this->event->value,
            'event_label' => $this->event->label(),
            'message' => $this->message,

            /*
             * ⚠️ The stored name, not a lookup through `user_id`. The account
             * may be gone — that is precisely when this row is being read — and
             * a join would show the row as having no actor at all.
             */
            'user' => $this->user_name,
            'method' => $this->method,
            'path' => $this->path,
            'status' => $this->status,
            'ip' => $this->ip,
            'module' => $this->module,
            'context' => $this->context,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
