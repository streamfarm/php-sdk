<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A platform's part in a broadcast.
 *
 * The API document's `Broadcast.platforms[]`.
 */
final class BroadcastPlatform extends Model
{
    /** Вид площадки. */
    public readonly string $type;

    /** Сколько секунд шёл поток на площадку. */
    public readonly int $seconds;

    /** Отправлено, байт. */
    public readonly int $bytesOut;

    /** Пик зрителей по данным площадки; `null` — площадка их не сообщает. */
    public readonly ?int $peakViewers;

    protected function hydrate(array $data): void
    {
        $this->type = self::string($data, 'type');
        $this->seconds = self::int($data, 'seconds');
        $this->bytesOut = self::int($data, 'bytesOut');
        $this->peakViewers = self::intOrNull($data, 'peakViewers');
    }
}
