# StreamFarm SDK для PHP

[![Packagist](https://img.shields.io/packagist/v/streamfarm/sdk)](https://packagist.org/packages/streamfarm/sdk)
[![CI](https://github.com/streamfarm/php-sdk/actions/workflows/ci.yml/badge.svg)](https://github.com/streamfarm/php-sdk/actions/workflows/ci.yml)

> **English.** The official PHP client for the [StreamFarm public API](https://api.streamfarm.ru/api/public/v1/docs):
> streams, platforms, ads and the ad overlay, the unified chat with moderation, the studio's guests, statistics and billing.
> PHP 8.1+, any PSR-18 HTTP client (Guzzle and Symfony get a timeout set), typed read-only models checked against the API's
> OpenAPI document, retries, pagination and a chat follower built in. The documentation below is in Russian; the code samples
> speak for themselves.

Библиотека для [публичного API StreamFarm](https://api.streamfarm.ru/api/public/v1/docs): трансляции, площадки, реклама и
её показ в эфире, единый чат с модерацией, гости студии, статистика и тариф — из вашего проекта на PHP.

- модели ответов с типами и описаниями полей из документации API, проверенные по её OpenAPI-документу;
- PHP 8.1+, любой PSR-18 HTTP-клиент; Guzzle и Symfony HttpClient — с тайм-аутом;
- повторы при сбоях и лимите запросов, исключения по причинам;
- перебор страниц, слежение за чатом и ожидание эфира.

## Установка

```bash
composer require streamfarm/sdk
```

Библиотеке нужен HTTP-клиент. Если в проекте его нет, поставьте Guzzle:

```bash
composer require guzzlehttp/guzzle
```

Guzzle или Symfony HttpClient библиотека находит сама и задаёт им тайм-аут. Любой другой PSR-18 клиент находит
[php-http/discovery](https://docs.php-http.org/en/latest/discovery.html) — тогда тайм-аут задайте ему сами, или передайте
свой клиент в `httpClient`.

## Ключ API

Ключ создаётся в личном кабинете: **Настройки → API-ключи**. Секрет показывается один раз. У ключа свои права (scopes),
срок и, если нужно, список трансляций, к которым он допущен. Какое право нужно методу, написано в таблице ниже и в его
описании.

API рассчитан на серверы и скрипты: **не отдавайте ключ в браузер и в приложения пользователей** — с ключом можно
управлять трансляциями от имени владельца. Храните его в переменной окружения `STREAMFARM_API_KEY`.

## Быстрый старт

```php
use StreamFarm\Chat\ChatEvent;
use StreamFarm\PlatformType;
use StreamFarm\StreamFarm;

$sf = new StreamFarm(); // ключ из STREAMFARM_API_KEY

$region = $sf->regions->list()[0];
$stream = $sf->streams->create(['name' => 'Вечерний эфир', 'regionUuid' => $region->uuid]);

// Twitch с ключом, сохранённым в кабинете, и свой RTMP-сервер
$sf->platforms->add($stream->uuid, ['type' => PlatformType::TWITCH]);
$sf->platforms->add($stream->uuid, ['type' => PlatformType::CUSTOM_1, 'server' => 'rtmp://live.example.org/app', 'key' => 'my-key']);

$credentials = $sf->streams->credentials($stream->uuid);
echo "OBS: {$credentials->rtmp->server} {$credentials->rtmp->key}\n";

$sf->streams->waitUntilLive($stream->uuid);

foreach ($sf->comments->watch($stream->uuid) as $event) {
    if (ChatEvent::COMMENT === $event->type) {
        echo "{$event->comment->author}: {$event->comment->message}\n";
    }
}
```

Готовые программы — в [`examples/`](examples): трансляция с нуля, модератор чата, реклама в эфире, отчёт за месяц.

Значения id — UUID из ответов API. Пустой id и `.` или `..` библиотека отклоняет сразу: из `..` адрес запроса
превратился бы в адрес трансляции.

Ключ не виден в `var_dump`, `print_r` и отладчиках, не попадает в тексты исключений, а в трассировках стека на PHP 8.2+
скрыт атрибутом `#[\SensitiveParameter]`.

## Клиент

```php
$sf = new StreamFarm('sf_…', [            // ключ; null — из STREAMFARM_API_KEY
    'baseUrl' => 'https://api.streamfarm.ru/api/public/v1', // по умолчанию; локальный стек: http://localhost:3001/api/public/v1
    'timeout' => 30,                      // секунд на запрос; для клиента, который библиотека создаёт сама
    'maxRetries' => 2,                    // повторы при сбоях (см. «Повторы»)
    'userAgent' => 'my-bot/1.2',          // добавляется к User-Agent: streamfarm-php/<версия> php/<версия> my-bot/1.2
    'httpClient' => $psr18Client,         // свой PSR-18 клиент (тогда тайм-аут — на нём)
    'requestFactory' => $psr17Factory,    // свои PSR-17 фабрики; по умолчанию находит php-http/discovery
    'streamFactory' => $psr17Factory,
    'onResponse' => function (StreamFarm\Http\ResponseInfo $info) { /* метод, путь, статус, попытка, время, X-Correlation-Id, лимит */ },
]);
```

## Методы

| Метод | Что делает | Право |
|---|---|---|
| `$sf->keyInfo()` | Ключ клиента: название, права, трансляции, срок | — |
| `$sf->regions->list()` | Регионы, в которых можно создать трансляцию | — |
| `$sf->connections->list()` | Подключённые соцсети: какие площадки добавляются без сервера и ключа | `connections:read` |
| `$sf->streams->list(page:, size:, search:)` | Страница трансляций, новые сначала | `streams:read` |
| `$sf->streams->all(size:, search:)` | Все трансляции, страница за страницей | `streams:read` |
| `$sf->streams->get($id)` | Трансляция: настройки, идёт ли эфир, лимиты, показатели | `streams:read` |
| `$sf->streams->create(['name' => …, 'regionUuid' => …])` | Создать трансляцию | `streams:write` |
| `$sf->streams->update($id, [...])` | Изменить переданные поля | `streams:write` |
| `$sf->streams->delete($id)` | Удалить, остановив эфир | `streams:write` |
| `$sf->streams->activate($id)` | Сделать активной трансляцию, замороженную сверх тарифа | `streams:write` |
| `$sf->streams->credentials($id)` | Сервер и ключ для энкодера (RTMP и WHIP) | `streams:credentials` |
| `$sf->streams->obsProfiles($id, orientation: …)` | Ступени готового профиля OBS, подогнанные под тариф и площадки: что отправляет каждая и какая нужна скорость отдачи | `streams:read` |
| `$sf->streams->obsProfile($id, $tier, orientation: …, encoder: …, withKey: …, lang: …)` | Файлы готового профиля OBS одной ступени: положить в папку `folder` и импортировать в OBS | `streams:read`, с ключом — ещё `streams:credentials` |
| `$sf->streams->regenerateCredentials($id)` | Сменить ключ, если старый попал к чужим: старый сразу перестаёт работать, идущий эфир прерывается; ответ — новые сервер и ключ | `streams:credentials` и `streams:write` |
| `$sf->streams->waitUntilLive($id, timeout:, interval:)` | Дождаться эфира | `streams:read` |
| `$sf->platforms->list($streamId)` | Площадки трансляции и их состояние, без ключей | `platforms:read` |
| `$sf->platforms->add($streamId, ['type' => …, 'server' => …, 'key' => …])` | Добавить площадку | `platforms:write` |
| `$sf->platforms->setDestination($streamId, $platformId, $server, $key)` | Новый сервер и ключ площадки | `platforms:write` |
| `$sf->platforms->enable(…)` / `disable(…)` | Включить и выключить площадку | `platforms:write` |
| `$sf->platforms->delete($streamId, $platformId)` | Убрать площадку | `platforms:write` |
| `$sf->ads->list($streamId)` | Реклама трансляции | `ads:read` |
| `$sf->ads->create($streamId, ['title' => …, 'advertiser' => …, 'erid' => …])` | Добавить рекламу | `ads:write` |
| `$sf->ads->update($streamId, $adId, [...])` | Изменить; `null` очищает рекламодателя или ERID | `ads:write` |
| `$sf->ads->delete($streamId, $adId)` | Удалить рекламу не в эфире | `ads:write` |
| `$sf->overlay->get($streamId)` | Что в оверлее сейчас и сколько осталось | `ads:read` |
| `$sf->overlay->show($streamId, $adUuid, durationSec:)` | Показать рекламу в эфире | `overlay:write` |
| `$sf->overlay->hide($streamId)` | Скрыть рекламу | `overlay:write` |
| `$sf->comments->list($streamId, after:, since:, limit:, platformTypes:)` | Комментарии, старые сначала | `comments:read` |
| `$sf->comments->watch($streamId, …)` | Следить за чатом (см. «Чат») | `comments:read` |
| `$sf->comments->listDeleted($streamId, since:, limit:)` | Комментарии, которые удалил стример | `comments:read` |
| `$sf->comments->counts($streamId, since:, platformTypes:)` | Сколько комментариев, всего и по площадкам | `comments:read` |
| `$sf->comments->delete($streamId, $commentId)` | Удалить комментарий на площадке | `comments:moderate` |
| `$sf->comments->ban($streamId, $commentId, durationSec:)` | Тайм-аут автору или бан навсегда (без `durationSec`) | `comments:moderate` |
| `$sf->studio->get($streamId)` | Комната студии: доступна ли, кто в ней, приглашения | `studio:read` |
| `$sf->studio->participants($streamId)` | Кто в комнате | `studio:read` |
| `$sf->studio->removeParticipant($streamId, $identity)` | Удалить гостя из комнаты | `studio:write` |
| `$sf->studio->invites($streamId)` | Приглашения (ссылки — только с `studio:write`) | `studio:read` |
| `$sf->studio->createInvite($streamId, label:, maxUses:, expiresInHours:)` | Пригласить гостя: `->invite`, `->url` | `studio:write` |
| `$sf->studio->revokeInvite($streamId, $inviteId)` | Отозвать приглашение | `studio:write` |
| `$sf->studio->hostToken($streamId)` | Токен ведущего для комнаты (LiveKit) | `studio:write` |
| `$sf->stats->get(from:, to:, interval:, timeZone:, streamUuid:)` | Время в эфире, трафик, эфиры по дням или месяцам | `streams:read` |
| `$sf->broadcasts->list(page:, size:, streamUuid:, from:, to:)` / `all(…)` | История эфиров | `streams:read` |
| `$sf->account->plan()` | Тариф: опции, лимиты и сколько занято, что продаётся | `billing:read` |
| `$sf->account->payments(page:, size:)` / `allPayments()` | Платежи | `billing:read` |

Параметры запросов — именованные аргументы. Тела запросов, где полей много или их можно очистить (`create`, `update`,
`platforms->add`), — массивы: в `ads->update` ключ со значением `null` очищает поле, а отсутствующий ключ оставляет как
есть. Значения перечислений — в классах констант `PlatformType`, `StreamCategory`, `Scope`, `ErrorCode`.

Методы возвращают модели (`StreamFarm\Model\…`) или их списки. Поля моделей — типизированные свойства только для
чтения, время — `DateTimeImmutable`. `toArray()` отдаёт объект как его прислал API, вместе с полями, которых эта версия
библиотеки ещё не знает. Списки со страницами (`streams->list`, `broadcasts->list`, `account->payments`) возвращают
`Page`: её можно обойти `foreach`, у неё есть `->items`, `->pagination` и `hasMore()`.

## Страницы

```php
foreach ($sf->streams->all() as $stream) {
    echo $stream->name, $stream->live ? ' — в эфире' : '', "\n";
}
```

`all()` запрашивает страницы по очереди и останавливается, когда они кончились или вы вышли из цикла. Трансляция,
созданная во время перебора, сдвигает список, но одна и та же трансляция не попадётся дважды.

## Чат

`comments->watch()` — бесконечный генератор: каждый новый комментарий один раз, со всех площадок, в порядке, в котором
StreamFarm их получил, и удаления стримера:

```php
foreach ($sf->comments->watch(
    $streamId,
    interval: 5,                          // секунд между чтениями
    platformTypes: [PlatformType::TWITCH, PlatformType::YOUTUBE],
    includeHistory: false,                // true — сначала последние historyLimit (100) комментариев
    deletions: true,                      // события ChatEvent::DELETED
    onError: fn (Throwable $e) => error_log($e->getMessage()), // сбои, которые watch пережидает
    stop: function () use (&$shutdown): bool { return $shutdown; }, // после каждого чтения: true — закончить
) as $event) {
    if (ChatEvent::COMMENT === $event->type) {
        show($event->comment);
    } else {
        hide($event->uuid);
    }
}
```

- Watch читает чат курсором `after` — по времени получения комментария (`receivedAt`), а не публикации на площадке
  (`publishedAt`). YouTube и VK StreamFarm читает раз в 15–60 секунд, поэтому их комментарии приходят позже более новых
  с Twitch; курсор по `publishedAt` такие опоздавшие терял бы. API без `after` (до его выхода) watch читает по `since` с
  запасом в 2 минуты.
- С удалениями watch делает два запроса за интервал: при 5 с это 24 запроса в минуту из 120 на ключ.
- Сбои сети, ошибки сервера и лимит запросов watch пережидает (пауза удваивается, до минуты) и сообщает о них в
  `onError`. Остальные исключения — нет права, нет трансляции, нет единого чата в тарифе (`plan_limit`) — выходят из
  цикла.
- Выйти из цикла можно `break` или через `stop`.
- Пока программа читает чат, StreamFarm читает YouTube так же часто, как для открытой студии.

## Исключения

Все исключения библиотеки реализуют `StreamFarm\Exception\StreamFarmException`. Если ответил API — `ApiException` с
методами `getStatus()`, `getErrorCode()`, `getDetails()`, `getCorrelationId()` (назовите его, если пишете в поддержку) и
`getRateLimit()`. Класс зависит от HTTP-статуса, точная причина — в `getErrorCode()`:

| Класс | Статус | Например |
|---|---|---|
| `AuthenticationException` | 401 | Нет ключа, ключ неверный, отозван или истёк |
| `PermissionException` | 403 | `insufficient_scope` — нет права (`details['required']`), `plan_limit` — лимит тарифа (`limit`, `max`, `current`), `account_blocked` — аккаунт заблокирован администрацией StreamFarm, `forbidden` |
| `NotFoundException` | 404 | Нет объекта, он чужой или вне трансляций ключа |
| `ConflictException` | 409 | `stream_not_live`, `connection_required` (`details['type']`), `ad_on_air`, `invite_limit`, … |
| `ValidationException` | 400, 422 | `bad_request` (`details` — где), `ad_incomplete`, `ad_text_too_long`, `not_supported` |
| `RateLimitException` | 429 | Больше 120 запросов в минуту; `getRetryAfter()` — через сколько секунд можно снова |
| `ServerException` | 5xx | `core_unavailable`, `platform_unavailable`, `platform_refused`, `platform_quota_exceeded`, … |
| `ConnectionException` | — | Ответа нет: DNS, TLS, обрыв; `getPrevious()` — исключение HTTP-клиента |
| `TimeoutException` | — | Ответа нет дольше тайм-аута (подкласс `ConnectionException`) |
| `UnexpectedResponseException` | — | Ответ, который библиотека не может прочитать |
| `InvalidArgumentException` | — | Библиотеку вызвали неверно: нет ключа, пустой id, неизвестная настройка |
| `WaitTimeoutException` | — | `waitUntilLive` не дождался эфира |

```php
use StreamFarm\ErrorCode;
use StreamFarm\Exception\ConflictException;
use StreamFarm\Exception\PermissionException;
use StreamFarm\PlatformType;

try {
    $sf->platforms->add($streamId, ['type' => PlatformType::YOUTUBE]);
} catch (ConflictException $e) {
    if (ErrorCode::CONNECTION_REQUIRED !== $e->getErrorCode()) {
        throw $e;
    }
    echo "Подключите YouTube в кабинете\n";
} catch (PermissionException $e) {
    if (ErrorCode::PLAN_LIMIT !== $e->getErrorCode()) {
        throw $e;
    }
    echo 'Лимит тарифа: ', json_encode($e->getDetails()), "\n";
}
```

Все коды и их причины — в [документации API](https://api.streamfarm.ru/api/public/v1/docs). Код — строка: новые коды API
не ломают старые версии библиотеки.

## Повторы и лимит запросов

Запрос повторяется до `maxRetries` раз (по умолчанию 2) с паузой 0,5 с, 1 с, … :

- `429` — любой запрос: сверх лимита API отказывает до того, как что-то сделать. Пауза — из `Retry-After`; если API
  просит ждать дольше минуты, сразу `RateLimitException`;
- нет ответа, `502` (медиасервер, площадка или сервер комнат не ответили, API перезапускается), `503`, `504` — только
  `GET`, `PUT` и `DELETE`;
- `POST` и `PATCH` при ошибке сервера не повторяются: реклама могла уже выйти в эфир, автор — получить бан;
- отказы площадок (`platform_refused`, `platform_quota_exceeded`, `platform_reconnect_required`) не повторяются:
  повтор получит тот же ответ.

Лимит — 120 запросов в минуту на ключ. Остаток виден в `onResponse` (`$info->rateLimit`) и в `getRateLimit()` исключения.

## Если в API появилось новое

Новые поля ответов доступны сразу через `toArray()`. Новый маршрут, которого эта версия ещё не знает, можно вызвать
через `$sf->request()` — с ключом, повторами и исключениями библиотеки; ответ — массив:

```php
$answer = $sf->request('GET', "/streams/$streamId/something-new", ['limit' => 10]);
```

## Разработка

```bash
composer install
composer test            # тесты, без сети
composer analyse         # PHPStan, уровень max
composer cs              # стиль (cs:fix — поправить)
```

- `spec/openapi.json` — снимок OpenAPI-документа API. Тесты проверяют по нему каждый метод (`ContractTest`) и каждую
  модель — те же поля, та же обязательность, те же типы (`ModelsTest`). `composer spec:update` скачивает свежий снимок,
  `composer spec:check` сравнивает его с живым API (раз в неделю это делает GitHub Actions).
- `composer test:live` — проверка на настоящем API с ключом из `STREAMFARM_API_KEY` (и `STREAMFARM_BASE_URL`); с
  `STREAMFARM_WRITE=1` создаёт временную трансляцию и удаляет её.
- Выпуск: версия в `StreamFarm::VERSION` и `CHANGELOG.md`, затем тег `vX.Y.Z` — Packagist подхватывает его сам.

## Лицензия

[MIT](LICENSE)
