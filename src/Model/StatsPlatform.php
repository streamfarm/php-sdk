<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A kind of platform's time on air and traffic.
 *
 * The API document's `Stats.platforms[]`.
 */
final class StatsPlatform extends Model
{
    /** Вид площадки: `youtube`, `twitch`, `vklive`, `custom_1`… */
    public readonly string $type;

    /** Сколько секунд шёл поток на площадку. */
    public readonly int $seconds;

    /** Отправлено на площадку, байт. */
    public readonly int $bytesOut;

    protected function hydrate(array $data): void
    {
        $this->type = self::string($data, 'type');
        $this->seconds = self::int($data, 'seconds');
        $this->bytesOut = self::int($data, 'bytesOut');
    }
}
