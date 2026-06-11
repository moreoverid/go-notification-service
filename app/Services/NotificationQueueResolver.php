<?php

namespace App\Services;

use App\Enums\NotificationPriority;

final class NotificationQueueResolver
{
    public const HIGH_QUEUE = 'notifications_high';
    public const NORMAL_QUEUE = 'notifications_normal';

    public static function resolve(NotificationPriority $priority): string
    {
        return $priority === NotificationPriority::High
            ? self::HIGH_QUEUE
            : self::NORMAL_QUEUE;
    }
}
