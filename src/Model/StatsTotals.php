<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The period's totals.
 *
 * The API document's `Stats.totals`.
 */
final class StatsTotals extends Model
{
    /** Время в эфире, секунд: сумма корзин. */
    public readonly int $seconds;

    /** Принято от энкодера, байт. */
    public readonly int $bytesIn;

    /** Отправлено на площадки, байт. */
    public readonly int $bytesOut;

    /** Эфиров, начавшихся в периоде, — по истории эфиров. */
    public readonly int $broadcasts;

    /** Эфир периода с самым большим числом зрителей; `null` — зрителей не было. */
    public readonly ?StatsPeak $peak;

    protected function hydrate(array $data): void
    {
        $this->seconds = self::int($data, 'seconds');
        $this->bytesIn = self::int($data, 'bytesIn');
        $this->bytesOut = self::int($data, 'bytesOut');
        $this->broadcasts = self::int($data, 'broadcasts');
        $this->peak = self::modelOrNull($data, 'peak', StatsPeak::class);
    }
}
