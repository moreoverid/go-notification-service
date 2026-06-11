<?php

namespace App\Providers;

use App\DTO\ProviderResult;
use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Models\Notification;
use App\Providers\Contracts\NotificationProviderInterface;
use Illuminate\Support\Str;

final class SmsNotificationProviderMock implements NotificationProviderInterface
{
    public function send(Notification $notification): ProviderResult
    {
        // Управляемые сценарии нужны для ручного тестирования API:
        // recipient_id = 500 -> временная ошибка, Laravel сделает retry.
        // recipient_id = 404 -> постоянная ошибка, notification станет dropped.
        if ($notification->recipient_id === 500) {
            throw new TemporaryProviderException('SMS gateway timeout.');
        }

        if ($notification->recipient_id === 404) {
            throw new PermanentProviderException('Invalid phone number.');
        }

        return new ProviderResult(
            providerMessageId: 'sms_'.Str::uuid()->toString(),
            delivered: true,
        );
    }
}
