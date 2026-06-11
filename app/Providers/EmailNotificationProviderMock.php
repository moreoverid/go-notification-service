<?php

namespace App\Providers;

use App\DTO\ProviderResult;
use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Models\Notification;
use App\Providers\Contracts\NotificationProviderInterface;
use Illuminate\Support\Str;

final class EmailNotificationProviderMock implements NotificationProviderInterface
{
    public function send(Notification $notification): ProviderResult
    {
        // Управляемые сценарии нужны для ручного тестирования API:
        // recipient_id = 500 -> временная ошибка, Laravel сделает retry.
        // recipient_id = 404 -> постоянная ошибка, notification станет dropped.
        if ($notification->recipient_id === 500) {
            throw new TemporaryProviderException('Email provider is temporarily unavailable.');
        }

        if ($notification->recipient_id === 404) {
            throw new PermanentProviderException('Invalid email address.');
        }

        return new ProviderResult(
            providerMessageId: 'email_'.Str::uuid()->toString(),
            delivered: true,
        );
    }
}
