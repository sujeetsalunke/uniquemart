<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;

class NotificationService
{
    public function notify(
        int $companyId,
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): UserNotification {
        return UserNotification::create([
            'company_id' => $companyId,
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
        ]);
    }

    public function notifyRoles(
        int $companyId,
        array $roleNames,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): void {
        $userIds = User::where('company_id', $companyId)
            ->where('status', 'active')
            ->whereHas('role', fn ($q) => $q->whereIn('name', $roleNames))
            ->pluck('id');

        foreach ($userIds as $userId) {
            $this->notify($companyId, (int) $userId, $type, $title, $message, $actionUrl);
        }
    }
}
