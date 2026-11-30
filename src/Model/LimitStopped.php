<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The stream's last broadcast stopped at the duration limit.
 *
 * The API document's `Stream.session.limitStopped`.
 */
final class LimitStopped extends Model
{
    /** Когда лимит остановил эфир. */
    public readonly \DateTimeImmutable $at;

    /** Лимит длительности в тот момент, в минутах: столько эфир и шёл. */
    public readonly int $minutes;

    protected function hydrate(array $data): void
    {
        $this->at = self::date($data, 'at');
        $this->minutes = self::int($data, 'minutes');
    }
}
