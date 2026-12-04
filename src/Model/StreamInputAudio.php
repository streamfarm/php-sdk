<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The audio the encoder publishes: codec and bitrate.
 *
 * The API document's `Stream.input.audio`.
 */
final class StreamInputAudio extends Model
{
    /** Кодек: `aac` — площадки и плеер принимают только его. */
    public readonly string $codec;

    /** Битрейт звука, кбит/с. */
    public readonly float $bitrateKbps;

    protected function hydrate(array $data): void
    {
        $this->codec = self::string($data, 'codec');
        $this->bitrateKbps = self::float($data, 'bitrateKbps');
    }
}
