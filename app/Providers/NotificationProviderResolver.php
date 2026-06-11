<?php

namespace App\Providers;

use App\Enums\NotificationChannel;
use App\Providers\Contracts\NotificationProviderInterface;
use App\Providers\Contracts\NotificationProviderResolverInterface;
use InvalidArgumentException;

final class NotificationProviderResolver implements NotificationProviderResolverInterface
{
    public function resolve(NotificationChannel $channel): NotificationProviderInterface
    {
        return match ($channel) {
            NotificationChannel::Sms => app(SmsNotificationProviderMock::class),
            NotificationChannel::Email => app(EmailNotificationProviderMock::class),
            default => throw new InvalidArgumentException('Unsupported notification channel.'),
        };
    }
}
