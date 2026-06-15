<?php

namespace App\Support;

use App\Models\SystemLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SystemLogWriter
{
    public static function write(
        string $actionGroup,
        string $actionName,
        ?string $description = null,
        ?Model $entity = null,
        array $oldValues = [],
        array $newValues = []
    ): void {
        try {
            $user = Auth::user();
            $request = request();

            $roleName = $user?->roles?->pluck('display_name')->first()
                ?? $user?->roles?->pluck('name')->first();

            SystemLog::query()->create([
                'user_id' => $user?->id,
                'username' => $user?->name ?? $user?->email,
                'role_name' => $roleName,

                'action_group' => $actionGroup,
                'action_name' => $actionName,

                'entity_type' => $entity ? get_class($entity) : null,
                'entity_id' => $entity?->getKey(),

                'description' => $description,

                'old_values' => $oldValues ?: null,
                'new_values' => $newValues ?: null,

                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'method' => $request?->method(),
                'url' => $request?->fullUrl(),

                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Không để lỗi ghi log làm hỏng nghiệp vụ chính.
        }
    }
}
