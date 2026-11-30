<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A region: the server that takes the broadcast.
 *
 * The API document's `Region`.
 */
final class Region extends Model
{
    public readonly string $uuid;

    /** Название. */
    public readonly string $name;

    /** Короткое имя. */
    public readonly string $shortKey;

    /**
     * Адрес сервера региона: туда OBS отправляет поток, а `https://{domain}/ping` отвечает 204 — по нему можно
     * измерить задержку и выбрать ближайший регион.
     */
    public readonly string $domain;

    /** Транскодируются ли новые трансляции региона (только у них есть рекламный оверлей). */
    public readonly bool $transcoding;

    /** Пишут ли новые трансляции региона запись для перемотки. */
    public readonly bool $dvr;

    /** Принимает ли регион эфир из браузера (студия, WHIP). */
    public readonly bool $browserBroadcast;

    /** Можно ли в студии звать гостей: у региона есть сервер комнат. */
    public readonly bool $guests;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->name = self::string($data, 'name');
        $this->shortKey = self::string($data, 'shortKey');
        $this->domain = self::string($data, 'domain');
        $this->transcoding = self::bool($data, 'transcoding');
        $this->dvr = self::bool($data, 'dvr');
        $this->browserBroadcast = self::bool($data, 'browserBroadcast');
        $this->guests = self::bool($data, 'guests');
    }
}
