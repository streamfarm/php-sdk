<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A broadcast of the history.
 *
 * The API document's `Broadcast`.
 */
final class Broadcast extends Model
{
    public readonly string $uuid;

    /** Трансляция; `null` — удалена. */
    public readonly ?StreamRef $stream;

    /** Начало эфира. */
    public readonly \DateTimeImmutable $startedAt;

    /** Конец; `null` — эфир идёт. */
    public readonly ?\DateTimeImmutable $endedAt;

    /** Длительность, секунд; у идущего — до сих пор. */
    public readonly int $seconds;

    /** Эфир идёт. */
    public readonly bool $live;

    /**
     * Почему закончился: `stopped` — энкодер остановили, `limit` — кончилось время эфира (лимит),
     * `input_bitrate` — битрейт выше допустимого, `input_height` — картинка больше, чем позволяет тариф,
     * `monthly_minutes` — кончилось время эфира тарифа на месяц, `lost` — пропал сигнал; `null` — эфир идёт.
     * Values: `stopped`, `limit`, `input_bitrate`, `input_height`, `monthly_minutes`, `lost`.
     */
    public readonly ?string $endReason;

    /** Как шёл поток: `rtmp` (RTMP или SRT) или `webrtc` (WHIP, студия). Values: `rtmp`, `webrtc`. */
    public readonly string $publishSource;

    /** Перекодировался ли поток. */
    public readonly bool $transcoding;

    /** Лимит эфира, минут; 0 — без лимита. */
    public readonly int $limitMinutes;

    /** Сколько раз энкодер переподключался в пределах эфира. */
    public readonly int $reconnects;

    /** Принято от энкодера, байт. */
    public readonly int $bytesIn;

    /** Отправлено на площадки, байт. */
    public readonly int $bytesOut;

    /** Зрителей: пик плеера StreamFarm плюс пик каждой площадки. */
    public readonly int $peakViewers;

    /** Разрешение потока, `1920x1080`. */
    public readonly ?string $resolution;

    /**
     * Площадки эфира, по порядку подключения.
     * @var list<BroadcastPlatform>
     */
    public readonly array $platforms;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->stream = self::modelOrNull($data, 'stream', StreamRef::class);
        $this->startedAt = self::date($data, 'startedAt');
        $this->endedAt = self::dateOrNull($data, 'endedAt');
        $this->seconds = self::int($data, 'seconds');
        $this->live = self::bool($data, 'live');
        $this->endReason = self::stringOrNull($data, 'endReason');
        $this->publishSource = self::string($data, 'publishSource');
        $this->transcoding = self::bool($data, 'transcoding');
        $this->limitMinutes = self::int($data, 'limitMinutes');
        $this->reconnects = self::int($data, 'reconnects');
        $this->bytesIn = self::int($data, 'bytesIn');
        $this->bytesOut = self::int($data, 'bytesOut');
        $this->peakViewers = self::int($data, 'peakViewers');
        $this->resolution = self::stringOrNull($data, 'resolution');
        $this->platforms = self::models($data, 'platforms', BroadcastPlatform::class);
    }
}
