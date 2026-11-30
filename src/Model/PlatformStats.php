<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A platform's figures while it is pushed to.
 *
 * The API document's `Platform.stats`.
 */
final class PlatformStats extends Model
{
    /** Битрейт, кбит/с. */
    public readonly float $bitrateKbps;

    /** Кадров в секунду. */
    public readonly float $fps;

    /** Разрешение. */
    public readonly ?string $resolution;

    /**
     * Зрители эфира на площадке, по её API; обновляется раз в 30–60 секунд. `null` — поток на площадку сейчас не
     * идёт или она не сообщает число: OK, Telegram, свой RTMP-сервер, а YouTube — если автор скрыл счётчик.
     */
    public readonly ?int $viewers;

    protected function hydrate(array $data): void
    {
        $this->bitrateKbps = self::float($data, 'bitrateKbps');
        $this->fps = self::float($data, 'fps');
        $this->resolution = self::stringOrNull($data, 'resolution');
        $this->viewers = self::intOrNull($data, 'viewers');
    }
}
