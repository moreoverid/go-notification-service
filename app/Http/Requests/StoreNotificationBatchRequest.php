<?php

namespace App\Http\Requests;

use App\DTO\CreateNotificationBatchData;
use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreNotificationBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::enum(NotificationChannel::class)],
            'priority' => ['required', 'string', Rule::enum(NotificationPriority::class)],
            'message' => ['required', 'string', 'max:1000'],
            'recipient_ids' => ['required', 'array', 'min:1', 'max:1000'],
            'recipient_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    public function idempotencyKey(): ?string
    {
        $key = $this->header('Idempotency-Key');

        return is_string($key) && trim($key) !== '' ? trim($key) : null;
    }

    public function toDto(): CreateNotificationBatchData
    {
        return new CreateNotificationBatchData(
            channel: NotificationChannel::from($this->string('channel')->toString()),
            priority: NotificationPriority::from($this->string('priority')->toString()),
            message: $this->string('message')->toString(),
            recipientIds: array_values(array_map('intval', $this->input('recipient_ids', []))),
        );
    }
}
