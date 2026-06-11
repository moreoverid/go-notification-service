<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Repositories\NotificationRepository;
use Illuminate\Http\JsonResponse;

final class SubscriberNotificationController extends Controller
{
    public function index(int $recipientId, NotificationRepository $repository): JsonResponse
    {
        return response()->json([
            'recipient_id' => $recipientId,
            'notifications' => NotificationResource::collection(
                $repository->findByRecipientId($recipientId)
            ),
        ]);
    }
}
