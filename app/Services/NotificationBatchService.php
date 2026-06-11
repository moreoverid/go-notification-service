<?php

namespace App\Services;

use App\DTO\CreateNotificationBatchData;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class NotificationBatchService
{
    public static function create(CreateNotificationBatchData $data, ?string $idempotencyKey = null): NotificationBatch
    {
        if ($idempotencyKey !== null) {
            $existingBatch = self::findByIdempotencyKey($idempotencyKey);

            if ($existingBatch !== null) {
                return $existingBatch;
            }
        }

        $lock = $idempotencyKey !== null
            ? Cache::lock('idempotency:notification-batch:'.$idempotencyKey, 10)
            : null;

        if ($lock !== null && ! $lock->get()) {
            throw new RuntimeException('Request with this Idempotency-Key is already being processed.');
        }

        try {
            if ($idempotencyKey !== null) {
                $existingBatch = self::findByIdempotencyKey($idempotencyKey);

                if ($existingBatch !== null) {
                    return $existingBatch;
                }
            }

            /** @var array{batch: NotificationBatch, notification_ids: list<int>} $result */
            $result = DB::transaction(function () use ($data, $idempotencyKey): array {
                $batch = NotificationBatch::query()->create([
                    'idempotency_key' => $idempotencyKey,
                    'channel' => $data->channel,
                    'priority' => $data->priority,
                    'message' => $data->message,
                    'total_count' => count($data->recipientIds),
                ]);

                $notificationIds = [];

                foreach ($data->recipientIds as $recipientId) {
                    $notification = Notification::query()->create([
                        'batch_id' => $batch->id,
                        'recipient_id' => $recipientId,
                        'channel' => $data->channel,
                        'priority' => $data->priority,
                        'message' => $data->message,
                        'status' => NotificationStatus::Queued,
                    ]);

                    $notificationIds[] = $notification->id;
                }

                return [
                    'batch' => $batch,
                    'notification_ids' => $notificationIds,
                ];
            });

            foreach ($result['notification_ids'] as $notificationId) {
                SendNotificationJob::dispatch($notificationId)
                    ->onConnection('rabbitmq')
                    ->onQueue(NotificationQueueResolver::resolve($data->priority));
            }

            return $result['batch'];
        } finally {
            $lock?->release();
        }
    }

    private static function findByIdempotencyKey(string $idempotencyKey): ?NotificationBatch
    {
        /** @var NotificationBatch|null $batch */
        $batch = NotificationBatch::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        return $batch;
    }
}
