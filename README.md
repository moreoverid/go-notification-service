# Notification Service

Микросервис уведомлений на Laravel.

Сервис предоставляет API для массовой отправки SMS/Email-уведомлений, поддерживает приоритеты, хранит статусы доставки и обрабатывает отправку асинхронно через RabbitMQ.

## Стек

- PHP 8.4
- Laravel 12
- PostgreSQL 16
- RabbitMQ 4.3 Management
- Redis 7
- Docker Compose
- PHPUnit

## Архитектурная идея

Credentials демонстрационные.

```text
Client
  |
  v
/api/v1/notification-batches
  |
  v
Laravel Controller -> FormRequest -> NotificationBatchService
  |
  +--> PostgreSQL
  |      - notification_batches
  |      - notifications
  |
  +--> Redis
  |      - idempotency lock
  |      - notification send lock
  |
  v
RabbitMQ Laravel Queue
  |
  +--> notifications_high
  +--> notifications_normal
          |
          v
SendNotificationJob -> NotificationSendingService -> Mock Provider
```

Контроллеры тонкие: принимают HTTP-запрос, вызывают сервис или репозиторий и возвращают JSON.

Write-сценарии вынесены в `app/Services`.
Read-запросы вынесены в `app/Repositories`.
Валидация вынесена в `FormRequest`.

## Почему RabbitMQ + Redis

RabbitMQ используется как persistent queue для асинхронной доставки задач.
Redis используется не как брокер, а для вспомогательных механизмов:

- lock по `Idempotency-Key` при создании batch;
- lock на отправку конкретного notification;
- защита от параллельной обработки одного уведомления.

## Приоритеты

Приоритет реализован через разные очереди:

```text
high   -> notifications_high
normal -> notifications_normal
```

В `docker-compose.yml` запущены два отдельных worker-сервиса:

```text
worker-high
worker-normal
```

Так транзакционные уведомления не ждут, пока будет разобрана большая маркетинговая очередь.

## Гарантии доставки и идемпотентность

Сервис рассчитан на модель `at-least-once`: job может быть доставлена повторно.

Бизнес-идемпотентность достигается так:

1. При повторном API-запросе с тем же `Idempotency-Key` возвращается уже созданный batch.
2. Перед отправкой notification проверяется статус.
3. Если notification уже `sent`, `delivered` или `dropped`, provider повторно не вызывается.
4. На время отправки берётся Redis lock `notification:send:{id}`.

То есть технически сообщение может быть обработано несколько раз, но реальная отправка провайдеру должна произойти только один раз.

## Компромиссы решения

В этом тестовом задании намеренно не реализован Outbox Pattern.

Упрощённая схема такая:

```text
DB transaction -> commit -> dispatch Laravel Job to RabbitMQ
```

Это достаточно для демонстрации очередей, retry, дедупликации и тестов.

## Запуск

```bash
docker compose up -d --build
```

После запуска API будет доступен на:

```text
http://localhost:8000
```

RabbitMQ Management UI:

```text
http://localhost:15672
login: guest
password: guest
```

## API

Все endpoints начинаются с префикса:

```text
/api/v1
```

### Создать массовую рассылку

```http
POST /api/v1/notification-batches
Idempotency-Key: batch-001
Content-Type: application/json
```

```json
{
  "channel": "sms",
  "priority": "high",
  "message": "Ваш код доступа: 1234",
  "recipient_ids": [1001, 1002, 1003]
}
```

Ответ:

```json
{
  "batch_id": 1,
  "status": "accepted",
  "notifications_count": 3
}
```

### Получить статус рассылки

```http
GET /api/v1/notification-batches/1
```

Ответ:

```json
{
  "batch_id": 1,
  "channel": "sms",
  "priority": "high",
  "message": "Ваш код доступа: 1234",
  "total": 3,
  "statuses": {
    "queued": 0,
    "sent": 0,
    "delivered": 3,
    "dropped": 0
  },
  "created_at": "2026-06-11T10:00:00.000000Z"
}
```

### Получить историю уведомлений подписчика

```http
GET /api/v1/subscribers/1001/notifications
```

Ответ:

```json
{
  "recipient_id": 1001,
  "notifications": [
    {
      "id": 1,
      "batch_id": 1,
      "channel": "sms",
      "priority": "high",
      "message": "Ваш код доступа: 1234",
      "status": "delivered",
      "attempts": 1,
      "provider_message_id": "sms_xxx",
      "last_error": null,
      "created_at": "2026-06-11T10:00:00.000000Z",
      "sent_at": "2026-06-11T10:00:01.000000Z",
      "delivered_at": "2026-06-11T10:00:01.000000Z",
      "dropped_at": null
    }
  ]
}
```

## Управляемые ошибки mock-провайдеров

Для ручной проверки retry и dropped-статусов в mock-провайдерах заложены специальные recipient id:

```text
recipient_id = 500 -> временная ошибка, job будет retry
recipient_id = 404 -> постоянная ошибка, notification станет dropped
```

Пример:

```json
{
  "channel": "email",
  "priority": "normal",
  "message": "Проверка ошибок",
  "recipient_ids": [1001, 404, 500]
}
```

Пример отправки запроса с помощью curl в приоритетную очередь:
```shell
curl -i -X POST "http://localhost:8000/api/v1/notification-batches" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Idempotency-Key: test-batch-001" \
  -d '{
    "channel": "sms",
    "priority": "high",
    "message": "Ваш код доступа: 1234",
    "recipient_ids": [1001, 1002, 1003]
  }'
```

Пример отправки запроса с помощью curl в нормальную очередь:
```shell
curl -i -X POST "http://localhost:8000/api/v1/notification-batches" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "Idempotency-Key: test-batch-002" \
  -d '{
    "channel": "email",
    "priority": "normal",
    "message": "Тестовое email-уведомление",
    "recipient_ids": [2001, 2002, 2003]
  }'
```

## OpenAPI

Описание API лежит в файле:

```text
docs/openapi.yaml
```

## Тесты

Запуск тестов:

```bash
docker compose exec app php artisan test
```

Или напрямую:

```bash
docker compose exec app vendor/bin/phpunit
```

Покрытые сценарии:

- создание batch и notifications;
- валидация входных данных;
- дедупликация по `Idempotency-Key`;
- получение статуса batch;
- получение истории уведомлений подписчика;
- выбор очереди по приоритету;
- успешная отправка notification;
- защита от повторной отправки;
- permanent provider error -> `dropped`;
- temporary provider error -> notification остаётся `queued`, job уходит на retry.

## Структура проекта

```text
app/
  DTO/
  Enums/
  Exceptions/
  Http/
    Controllers/Api/V1/
    Requests/
    Resources/
  Jobs/
  Models/
  Providers/
    Contracts/
  Repositories/
  Services/

database/
  migrations/
  factories/

docs/
  openapi.yaml

tests/
  Feature/
  Unit/
```

## Важные команды

Посмотреть логи API:

```bash
docker compose logs -f app
```

Посмотреть логи high-priority worker:

```bash
docker compose logs -f worker-high
```

Посмотреть логи normal-priority worker:

```bash
docker compose logs -f worker-normal
```

Перезапустить worker:

```bash
docker compose restart worker-high worker-normal
```

Остановить проект:

```bash
docker compose down
```

Удалить volume PostgreSQL:

```bash
docker compose down -v
```
