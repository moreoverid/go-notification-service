<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('service:about', function (): void {
    $this->info('Notification Service: Laravel + RabbitMQ + Redis + PostgreSQL');
})->purpose('Показать краткое описание сервиса');
