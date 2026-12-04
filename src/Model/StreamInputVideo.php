<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The video the encoder publishes: codec, frame size and rate, bitrate, keyframe interval.
 *
 * The API document's `Stream.input.video`.
 */
final class StreamInputVideo extends Model
{
    /**
     * Кодек: `h264` — площадки принимают только его; `hevc`, `av1`, `vp9`… уходят на площадки только с
     * перекодированием.
     */
    public readonly string $codec;

    /** Ширина кадра, пикселей. */
    public readonly int $width;

    /** Высота кадра, пикселей. */
    public readonly int $height;

    /** Кадров в секунду. */
    public readonly float $fps;

    /** Битрейт видео, кбит/с. */
    public readonly float $bitrateKbps;

    /**
     * Сколько секунд между ключевыми кадрами: оценка по счётчикам кадров с начала эфира, точность — полинтервала.
     * Площадки ждут ключевой кадр раз в 2 с; у трансляции без перекодирования (`transcoding: false`) при интервале
     * больше 2,5 с эфир на площадке может запускаться с ошибкой, зрители дольше ждут картинку, а после сбоя она
     * дольше стоит. В OBS — «Интервал ключевых кадров» 2 (у «авто» — 250 кадров, 8 с при 30 к/с). Перекодированный
     * поток получает свой ключевой кадр раз в 2 с, эфир из браузера — тоже. `null` — первые секунды эфира.
     */
    public readonly ?float $keyframeIntervalSec;

    protected function hydrate(array $data): void
    {
        $this->codec = self::string($data, 'codec');
        $this->width = self::int($data, 'width');
        $this->height = self::int($data, 'height');
        $this->fps = self::float($data, 'fps');
        $this->bitrateKbps = self::float($data, 'bitrateKbps');
        $this->keyframeIntervalSec = self::floatOrNull($data, 'keyframeIntervalSec');
    }
}
