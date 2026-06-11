<?php

use App\Http\Controllers\Api\V1\NotificationBatchController;
use App\Http\Controllers\Api\V1\SubscriberNotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/notification-batches', [NotificationBatchController::class, 'store']);
    Route::get('/notification-batches/{batch}', [NotificationBatchController::class, 'show']);

    Route::get('/subscribers/{recipientId}/notifications', [SubscriberNotificationController::class, 'index'])
        ->whereNumber('recipientId');
});
