<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNotificationBatchRequest;
use App\Models\NotificationBatch;
use App\Repositories\NotificationBatchRepository;
use App\Services\NotificationBatchService;
use Illuminate\Http\JsonResponse;

final class NotificationBatchController extends Controller
{
    public function store(StoreNotificationBatchRequest $request): JsonResponse
    {
        $batch = NotificationBatchService::create(
            data: $request->toDto(),
            idempotencyKey: $request->idempotencyKey(),
        );

        return response()->json([
            'batch_id' => $batch->id,
            'status' => 'accepted',
            'notifications_count' => $batch->total_count,
        ], 202);
    }

    public function show(NotificationBatch $batch, NotificationBatchRepository $repository): JsonResponse
    {
        return response()->json([
            'batch_id' => $batch->id,
            'channel' => $batch->channel->value,
            'priority' => $batch->priority->value,
            'message' => $batch->message,
            'total' => $batch->total_count,
            'statuses' => $repository->getStatusSummary($batch),
            'created_at' => $batch->created_at?->toISOString(),
        ]);
    }
}
