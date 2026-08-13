<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * AuditLogResource — سجل تدقيق (Read-only للأدمن).
 * البيانات قبل/بعد مُفلترة أصلًا في AuditLogService من أي حقول حساسة.
 */
class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'actor_id' => $this->actor_id,
            'actor_role' => $this->actor_role,
            'action' => $this->action,
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'before_data' => $this->before_data,
            'after_data' => $this->after_data,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
