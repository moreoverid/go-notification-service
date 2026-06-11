<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_id',
        'recipient_id',
        'channel',
        'priority',
        'message',
        'status',
        'attempts',
        'provider_message_id',
        'last_error',
        'sent_at',
        'delivered_at',
        'dropped_at',
    ];

    protected $casts = [
        'batch_id' => 'integer',
        'recipient_id' => 'integer',
        'channel' => NotificationChannel::class,
        'priority' => NotificationPriority::class,
        'status' => NotificationStatus::class,
        'attempts' => 'integer',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'dropped_at' => 'datetime',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'batch_id');
    }

    public function isQueued(): bool
    {
        return $this->status === NotificationStatus::Queued;
    }
}
