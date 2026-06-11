<?php

namespace App\Jobs;

use App\Models\Notification;
use App\Services\NotificationSendingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class SendNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly int $notificationId)
    {
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [5, 30, 60];
    }

    public function handle(): void
    {
        NotificationSendingService::send($this->notificationId);
    }

    public function failed(Throwable $exception): void
    {
        /** @var Notification|null $notification */
        $notification = Notification::query()->find($this->notificationId);

        if ($notification === null || ! $notification->isQueued()) {
            return;
        }

        NotificationSendingService::markAsDropped($notification, $exception);
    }
}
