<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The RTMP server and key, as OBS takes them.
 *
 * The API document's `Credentials.rtmp`.
 */
final class RtmpCredentials extends Model
{
    /** «Сервер» в OBS. */
    public readonly string $server;

    /** «Ключ потока» в OBS. */
    public readonly string $key;

    /** Сервер и ключ одним адресом (ffmpeg, Larix). */
    public readonly string $url;

    protected function hydrate(array $data): void
    {
        $this->server = self::string($data, 'server');
        $this->key = self::string($data, 'key');
        $this->url = self::string($data, 'url');
    }
}
