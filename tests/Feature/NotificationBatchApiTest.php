<?php

namespace Tests\Feature;

use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Services\NotificationQueueResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class NotificationBatchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_batch_and_notifications(): void
    {
        Queue::fake();

        $response = $this->postJson('/api/v1/notification-batches', [
            'channel' => 'sms',
            'priority' => 'high',
            'message' => 'Ваш код доступа: 1234',
            'recipient_ids' => [1001, 1002, 1003],
        ], [
            'Idempotency-Key' => 'batch-key-1',
        ]);

        $response
            ->assertAccepted()
            ->assertJsonPath('status', 'accepted')
            ->assertJsonPath('notifications_count', 3);

        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 3);
        $this->assertDatabaseHas('notifications', [
            'recipient_id' => 1001,
            'status' => NotificationStatus::Queued->value,
        ]);

        Queue::assertPushedOn(NotificationQueueResolver::HIGH_QUEUE, SendNotificationJob::class);
    }

    public function test_it_deduplicates_request_by_idempotency_key(): void
    {
        Queue::fake();

        $payload = [
            'channel' => 'email',
            'priority' => 'normal',
            'message' => 'Акция недели',
            'recipient_ids' => [2001, 2002],
        ];

        $first = $this->postJson('/api/v1/notification-batches', $payload, [
            'Idempotency-Key' => 'same-key',
        ]);

        $second = $this->postJson('/api/v1/notification-batches', $payload, [
            'Idempotency-Key' => 'same-key',
        ]);

        $first->assertAccepted();
        $second->assertAccepted();
        $this->assertSame($first->json('batch_id'), $second->json('batch_id'));

        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_it_validates_payload(): void
    {
        $this->postJson('/api/v1/notification-batches', [
            'channel' => 'push',
            'priority' => 'urgent',
            'message' => '',
            'recipient_ids' => [1, 1],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['channel', 'priority', 'message', 'recipient_ids.1']);
    }

    public function test_it_returns_batch_status_summary(): void
    {
        $batch = NotificationBatch::factory()->create([
            'channel' => 'sms',
            'priority' => NotificationPriority::High,
            'total_count' => 2,
        ]);

        Notification::factory()->create([
            'batch_id' => $batch->id,
            'recipient_id' => 1,
            'status' => NotificationStatus::Delivered,
        ]);

        Notification::factory()->create([
            'batch_id' => $batch->id,
            'recipient_id' => 2,
            'status' => NotificationStatus::Dropped,
        ]);

        $this->getJson('/api/v1/notification-batches/'.$batch->id)
            ->assertOk()
            ->assertJsonPath('statuses.delivered', 1)
            ->assertJsonPath('statuses.dropped', 1)
            ->assertJsonPath('statuses.queued', 0);
    }

    public function test_it_returns_subscriber_notification_history(): void
    {
        Notification::factory()->create([
            'recipient_id' => 777,
            'status' => NotificationStatus::Delivered,
        ]);

        Notification::factory()->create([
            'recipient_id' => 888,
            'status' => NotificationStatus::Queued,
        ]);

        $this->getJson('/api/v1/subscribers/777/notifications')
            ->assertOk()
            ->assertJsonPath('recipient_id', 777)
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('notifications.0.status', NotificationStatus::Delivered->value);
    }
}
