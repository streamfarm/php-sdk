<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The WHIP address and token (WebRTC), as OBS 30+ takes them.
 *
 * The API document's `Credentials.whip`.
 */
final class WhipCredentials extends Model
{
    /** Адрес WHIP: «Сервер» в OBS 30+ с сервисом WHIP, адрес для `ffmpeg -f whip`. */
    public readonly string $url;

    /**
     * «Bearer Token» в OBS, `-authorization` в FFmpeg: секрет трансляции. Передаётся заголовком `Authorization:
     * Bearer`, а не в адресе.
     */
    public readonly string $bearerToken;

    protected function hydrate(array $data): void
    {
        $this->url = self::string($data, 'url');
        $this->bearerToken = self::string($data, 'bearerToken');
    }
}
