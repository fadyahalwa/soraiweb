<?php

namespace App\Services;

use App\Models\Activity;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ActivityLogger
{
    public static function log(
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId,
        string $description
    ): void {
        try {
            Activity::create([
                'user_id' => $userId,
                'action' => Str::limit($action, 100, ''),
                'entity_type' => Str::limit($entityType, 80, ''),
                'entity_id' => $entityId,
                'description' => Str::limit($description, 255, ''),
                'ip_address' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            Log::warning('ActivityLogger failed: ' . $e->getMessage());
        }
    }
}
