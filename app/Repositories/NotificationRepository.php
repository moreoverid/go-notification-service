<?php

namespace App\Repositories;

use App\Models\Notification;
use Illuminate\Database\Eloquent\Collection;

final class NotificationRepository
{
    /**
     * @return Collection<int, Notification>
     */
    public function findByRecipientId(int $recipientId): Collection
    {
        return Notification::query()
            ->where('recipient_id', $recipientId)
            ->latest('id')
            ->get();
    }
}
