<?php

namespace App\DTO;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;

final readonly class CreateNotificationBatchData
{
    /**
     * @param list<int> $recipientIds
     */
    public function __construct(
        public NotificationChannel $channel,
        public NotificationPriority $priority,
        public string $message,
        public array $recipientIds,
    ) {
    }
}
