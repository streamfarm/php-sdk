<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * Where a stream is pushed: a social platform or an RTMP server.
 *
 * The API document's `Platform`.
 */
final class Platform extends Model
{
    public readonly string $uuid;

    /**
     * Площадка. Values: `telegram`, `vk`, `vklive`, `ok`, `rutube`, `youtube`, `twitch`, `tiktok`, `likee`,
     * `goodgame`, `custom_1`, `custom_2`, `custom_3`, `custom_4`, `custom_5`.
     */
    public readonly ?string $type;

    /** Включена: получает поток, когда идёт эфир. */
    public readonly bool $enabled;

    /** Получает поток сейчас. */
    public readonly bool $live;

    /**
     * Почему площадка не принимает поток, пока идёт эфир, по последней строке FFmpeg: `refused` — площадка
     * отказала (неверный ключ, на площадке не создана трансляция), `unreachable` — по адресу сервера никто не
     * отвечает (неверный адрес или сервер недоступен), `dropped` — площадка принимает подключение и тут же
     * закрывает (чаще всего неверный ключ), `failed` — другой сбой. `null`, пока поток идёт или сбоя не было;
     * сбрасывается, когда поток пошёл, и с каждым новым эфиром. Values: `refused`, `unreachable`, `dropped`,
     * `failed`.
     */
    public readonly ?string $pushError;

    /** С какого момента площадка не принимает поток без перерыва; `null` без сбоя. */
    public readonly ?\DateTimeImmutable $pushErrorSince;

    /** Сервер приёма; `null` у площадок, которые выдают его сами (VK, VK Видео Live, YouTube, Telegram). */
    public readonly ?string $server;

    /** Страница эфира на площадке; `null`, если неизвестна. */
    public readonly ?string $watchUrl;

    /** Когда добавлена. */
    public readonly ?\DateTimeImmutable $createdAt;

    /** Первый эфир на площадке. */
    public readonly ?\DateTimeImmutable $firstLiveAt;

    /** Последний момент в эфире на площадке. */
    public readonly ?\DateTimeImmutable $lastLiveAt;

    public readonly PlatformStats $stats;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->type = self::stringOrNull($data, 'type');
        $this->enabled = self::bool($data, 'enabled');
        $this->live = self::bool($data, 'live');
        $this->pushError = self::stringOrNull($data, 'pushError');
        $this->pushErrorSince = self::dateOrNull($data, 'pushErrorSince');
        $this->server = self::stringOrNull($data, 'server');
        $this->watchUrl = self::stringOrNull($data, 'watchUrl');
        $this->createdAt = self::dateOrNull($data, 'createdAt');
        $this->firstLiveAt = self::dateOrNull($data, 'firstLiveAt');
        $this->lastLiveAt = self::dateOrNull($data, 'lastLiveAt');
        $this->stats = self::model($data, 'stats', PlatformStats::class);
    }
}
