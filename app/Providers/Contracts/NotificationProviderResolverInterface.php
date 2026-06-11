<?php

namespace App\Providers\Contracts;

use App\Enums\NotificationChannel;

interface NotificationProviderResolverInterface
{
    public function resolve(NotificationChannel $channel): NotificationProviderInterface;
}
