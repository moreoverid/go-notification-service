<?php

namespace App\Services;

use App\Enums\NotificationStatus;
use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Models\Notification;
use App\Providers\Contracts\NotificationProviderResolverInterface;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;

final class NotificationSendingService
{
    public static function send(int $notificationId): void
    {
        /** @var Notification $notification */
        $notification = Notification::query()->findOrFail($notificationId);

        if (! $notification->isQueued()) {
            return;
        }

        $lock = Cache::lock('notification:send:'.$notification->id, 30);

        if (! $lock->get()) {
            throw new RuntimeException('Notification is already being processed.');
        }

        try {
            $notification->refresh();

            if (! $notification->isQueued()) {
                return;
            }

            $notification->increment('attempts');

            /** @var NotificationProviderResolverInterface $resolver */
            $resolver = app(NotificationProviderResolverInterface::class);
            $provider = $resolver->resolve($notification->channel);
            $result = $provider->send($notification);

            $now = now();

            $notification->forceFill([
                'status' => $result->delivered ? NotificationStatus::Delivered : NotificationStatus::Sent,
                'provider_message_id' => $result->providerMessageId,
                'last_error' => null,
                'sent_at' => $now,
                'delivered_at' => $result->delivered ? $now : null,
            ])->save();
        } catch (TemporaryProviderException $exception) {
            $notification->forceFill([
                'last_error' => $exception->getMessage(),
            ])->save();

            throw $exception;
        } catch (PermanentProviderException $exception) {
            self::markAsDropped($notification, $exception);
        } finally {
            $lock->release();
        }
    }

    public static function markAsDropped(Notification $notification, Throwable $exception): void
    {
        $notification->forceFill([
            'status' => NotificationStatus::Dropped,
            'last_error' => $exception->getMessage(),
            'dropped_at' => now(),
        ])->save();
    }
}
