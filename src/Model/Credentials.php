<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * What an encoder publishes to the stream with.
 *
 * The API document's `Credentials`.
 */
final class Credentials extends Model
{
    public readonly RtmpCredentials $rtmp;

    /**
     * Эфир по WebRTC (WHIP): видео H.264 без B-кадров, звук Opus. `null`, если сервер региона трансляции не
     * принимает эфир по WebRTC.
     */
    public readonly ?WhipCredentials $whip;

    protected function hydrate(array $data): void
    {
        $this->rtmp = self::model($data, 'rtmp', RtmpCredentials::class);
        $this->whip = self::modelOrNull($data, 'whip', WhipCredentials::class);
    }
}
