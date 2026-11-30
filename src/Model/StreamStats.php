<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The broadcast's figures now.
 *
 * The API document's `Stream.stats`.
 */
final class StreamStats extends Model
{
    /** Битрейт входящего потока, кбит/с. */
    public readonly float $bitrateKbps;

    /** Кадров в секунду. */
    public readonly float $fps;

    /** Разрешение, например `1280x720`. */
    public readonly ?string $resolution;

    /** Зрители плеера StreamFarm: его страницы и плеера, встроенного на сайты. */
    public readonly int $viewers;

    /** Зрители всего: плеер StreamFarm и площадки, которые сообщают число зрителей (`stats.viewers` площадок). */
    public readonly int $totalViewers;

    /** Скорость обработки относительно реального времени (1 — успевает). */
    public readonly float $speed;

    protected function hydrate(array $data): void
    {
        $this->bitrateKbps = self::float($data, 'bitrateKbps');
        $this->fps = self::float($data, 'fps');
        $this->resolution = self::stringOrNull($data, 'resolution');
        $this->viewers = self::int($data, 'viewers');
        $this->totalViewers = self::int($data, 'totalViewers');
        $this->speed = self::float($data, 'speed');
    }
}
