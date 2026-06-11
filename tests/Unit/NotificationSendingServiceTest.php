<?php

namespace Tests\Unit;

use App\DTO\ProviderResult;
use App\Enums\NotificationStatus;
use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Models\Notification;
use App\Providers\Contracts\NotificationProviderInterface;
use App\Providers\Contracts\NotificationProviderResolverInterface;
use App\Services\NotificationSendingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class NotificationSendingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sends_queued_notification_and_marks_it_delivered(): void
    {
        $notification = Notification::factory()->create();

        $provider = Mockery::mock(NotificationProviderInterface::class);
        $provider->shouldReceive('send')
            ->once()
            ->andReturn(new ProviderResult('provider-id-1', delivered: true));

        $resolver = Mockery::mock(NotificationProviderResolverInterface::class);
        $resolver->shouldReceive('resolve')
            ->once()
            ->with($notification->channel)
            ->andReturn($provider);

        $this->app->instance(NotificationProviderResolverInterface::class, $resolver);

        NotificationSendingService::send($notification->id);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Delivered->value,
            'provider_message_id' => 'provider-id-1',
            'attempts' => 1,
        ]);
    }

    public function test_it_does_not_send_notification_twice(): void
    {
        $notification = Notification::factory()->create([
            'status' => NotificationStatus::Delivered,
            'provider_message_id' => 'already-sent',
        ]);

        $resolver = Mockery::mock(NotificationProviderResolverInterface::class);
        $resolver->shouldNotReceive('resolve');
        $this->app->instance(NotificationProviderResolverInterface::class, $resolver);

        NotificationSendingService::send($notification->id);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Delivered->value,
            'provider_message_id' => 'already-sent',
        ]);
    }

    public function test_it_marks_notification_dropped_on_permanent_provider_error(): void
    {
        $notification = Notification::factory()->create();

        $provider = Mockery::mock(NotificationProviderInterface::class);
        $provider->shouldReceive('send')
            ->once()
            ->andThrow(new PermanentProviderException('Invalid recipient.'));

        $resolver = Mockery::mock(NotificationProviderResolverInterface::class);
        $resolver->shouldReceive('resolve')->once()->andReturn($provider);
        $this->app->instance(NotificationProviderResolverInterface::class, $resolver);

        NotificationSendingService::send($notification->id);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => NotificationStatus::Dropped->value,
            'last_error' => 'Invalid recipient.',
            'attempts' => 1,
        ]);
    }

    public function test_it_keeps_notification_queued_on_temporary_error(): void
    {
        $notification = Notification::factory()->create();

        $provider = Mockery::mock(NotificationProviderInterface::class);
        $provider->shouldReceive('send')
            ->once()
            ->andThrow(new TemporaryProviderException('Gateway timeout.'));

        $resolver = Mockery::mock(NotificationProviderResolverInterface::class);
        $resolver->shouldReceive('resolve')->once()->andReturn($provider);
        $this->app->instance(NotificationProviderResolverInterface::class, $resolver);

        $this->expectException(TemporaryProviderException::class);

        try {
            NotificationSendingService::send($notification->id);
        } finally {
            $this->assertDatabaseHas('notifications', [
                'id' => $notification->id,
                'status' => NotificationStatus::Queued->value,
                'last_error' => 'Gateway timeout.',
                'attempts' => 1,
            ]);
        }
    }
}
