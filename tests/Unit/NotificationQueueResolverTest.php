<?php

namespace Tests\Unit;

use App\Enums\NotificationPriority;
use App\Services\NotificationQueueResolver;
use Tests\TestCase;

final class NotificationQueueResolverTest extends TestCase
{
    public function test_it_resolves_high_priority_queue(): void
    {
        $this->assertSame(
            NotificationQueueResolver::HIGH_QUEUE,
            NotificationQueueResolver::resolve(NotificationPriority::High),
        );
    }

    public function test_it_resolves_normal_priority_queue(): void
    {
        $this->assertSame(
            NotificationQueueResolver::NORMAL_QUEUE,
            NotificationQueueResolver::resolve(NotificationPriority::Normal),
        );
    }
}
