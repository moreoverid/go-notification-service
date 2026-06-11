<?php

namespace App\Providers\Contracts;

use App\DTO\ProviderResult;
use App\Models\Notification;

interface NotificationProviderInterface
{
    public function send(Notification $notification): ProviderResult;
}
