<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * What the encoder publishes, from the server's report while the stream is live.
 *
 * The API document's `Stream.input`.
 */
final class StreamInput extends Model
{
    /** Видео; `null` — энкодер не передаёт видео. */
    public readonly ?StreamInputVideo $video;

    /**
     * Звук; `null` — звук не приходит: энкодер его не передаёт или передаёт по RTMP в кодеке, который сервер
     * отбрасывает (MP3, Opus).
     */
    public readonly ?StreamInputAudio $audio;

    protected function hydrate(array $data): void
    {
        $this->video = self::modelOrNull($data, 'video', StreamInputVideo::class);
        $this->audio = self::modelOrNull($data, 'audio', StreamInputAudio::class);
    }
}
