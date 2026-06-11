<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notification>
 */
final class NotificationFactory extends Factory
{
    protected $model = Notification::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'batch_id' => NotificationBatch::factory(),
            'recipient_id' => fake()->numberBetween(1, 100000),
            'channel' => NotificationChannel::Sms,
            'priority' => NotificationPriority::Normal,
            'message' => fake()->sentence(),
            'status' => NotificationStatus::Queued,
            'attempts' => 0,
        ];
    }
}
