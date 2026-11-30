<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The period before, as long, to compare.
 *
 * The API document's `Stats.previous`.
 */
final class StatsPrevious extends Model
{
    /** Время в эфире, секунд. */
    public readonly int $seconds;

    /** Эфиров. */
    public readonly int $broadcasts;

    protected function hydrate(array $data): void
    {
        $this->seconds = self::int($data, 'seconds');
        $this->broadcasts = self::int($data, 'broadcasts');
    }
}
