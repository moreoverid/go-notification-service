<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Models\NotificationBatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationBatch>
 */
final class NotificationBatchFactory extends Factory
{
    protected $model = NotificationBatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idempotency_key' => null,
            'channel' => NotificationChannel::Sms,
            'priority' => NotificationPriority::Normal,
            'message' => fake()->sentence(),
            'total_count' => 1,
        ];
    }
}
