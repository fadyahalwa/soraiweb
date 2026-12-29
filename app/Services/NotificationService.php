<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Throwable;

class NotificationService
{
    public static function notify(
        int $userId,
        string $title,
        string $message,
        string $type = 'general',
        ?string $relatedType = null,
        ?int $relatedId = null
    ): void {
        try {
            Notification::create([
                'user_id' => $userId,
                'title' => mb_substr($title, 0, 180),
                'message' => $message,
                'notification_type' => mb_substr($type, 0, 60),
                'related_type' => $relatedType ? mb_substr($relatedType, 0, 80) : null,
                'related_id' => $relatedId,
            ]);
        } catch (Throwable) {
            // Do not break the primary business transaction if notification write fails.
        }
    }

    public static function notifyFounders(
        string $title,
        string $message,
        string $type = 'general',
        ?string $relatedType = null,
        ?int $relatedId = null,
        ?int $excludeUserId = null
    ): void {
        try {
            $query = User::where('is_active', true)
                ->whereHas('role', fn ($q) => $q->whereIn('name', ['super_admin', 'founder']));

            if ($excludeUserId !== null) {
                $query->where('id', '!=', $excludeUserId);
            }

            foreach ($query->pluck('id') as $uid) {
                self::notify((int) $uid, $title, $message, $type, $relatedType, $relatedId);
            }
        } catch (Throwable) {
            // Do not break primary workflow.
        }
    }
}
