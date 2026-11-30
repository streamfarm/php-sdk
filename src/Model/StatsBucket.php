<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A day or month of the statistics.
 *
 * The API document's `Stats.buckets[]`.
 */
final class StatsBucket extends Model
{
    /** День или первое число месяца. `YYYY-MM-DD`. */
    public readonly string $start;

    /**
     * Время в эфире, секунд; эфир через полночь делится между днями. `null` — не считалось: день до начала
     * истории эфиров, месяц до неё без месячного итога (у трансляции или ключа с ограничением их нет).
     */
    public readonly ?int $seconds;

    /** Принято от энкодера, байт; `null` — как у `seconds`. */
    public readonly ?int $bytesIn;

    /** Отправлено на площадки, байт; `null` — как у `seconds`. */
    public readonly ?int $bytesOut;

    /** Эфиров, начавшихся в этой корзине; `null` — где есть только месячный итог. */
    public readonly ?int $broadcasts;

    /**
     * Время в эфире по трансляциям, больше — раньше; пусто, где есть только месячный итог.
     * @var list<StatsBucketStream>
     */
    public readonly array $streams;

    protected function hydrate(array $data): void
    {
        $this->start = self::string($data, 'start');
        $this->seconds = self::intOrNull($data, 'seconds');
        $this->bytesIn = self::intOrNull($data, 'bytesIn');
        $this->bytesOut = self::intOrNull($data, 'bytesOut');
        $this->broadcasts = self::intOrNull($data, 'broadcasts');
        $this->streams = self::models($data, 'streams', StatsBucketStream::class);
    }
}
