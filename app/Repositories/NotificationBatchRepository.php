<?php

namespace App\Repositories;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Support\Facades\DB;

final class NotificationBatchRepository
{
    /**
     * @return array<string, int>
     */
    public function getStatusSummary(NotificationBatch $batch): array
    {
        $counts = Notification::query()
            ->where('batch_id', $batch->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $summary = [];

        foreach (NotificationStatus::cases() as $status) {
            $summary[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $summary;
    }
}
