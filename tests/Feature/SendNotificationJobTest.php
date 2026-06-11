<?php

namespace Tests\Feature;

use App\DTO\ProviderResult;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Providers\Contracts\NotificationProviderInterface;
use App\Providers\Contracts\NotificationProviderResolverInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class SendNotificationJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_processes_notification_and_updates_status(): void
    {
        $notification = Notification::factory()->create([
            'status' => NotificationStatus::Queued,
        ]);

        $provider = Mockery::mock(NotificationProviderInterface::class);
        $provider->shouldReceive('send')
            ->once()
            ->andReturn(new ProviderResult('provider-job-id', delivered: true));

        $resolver = Mockery::mock(NotificationProviderResolverInterface::class);
        $resolver->shouldReceive('resolve')
            ->once()
            ->with($notification->channel)
            ->andReturn($provider);

        $this->app->instance(NotificationProviderResolverInterface::class, $resolver);

        (new SendNotificationJob($notification->id))->handle();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Delivered->value,
            'provider_message_id' => 'provider-job-id',
            'attempts' => 1,
        ]);
    }
}
