<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * How much of the limits the account uses.
 *
 * The API document's `Plan.usage`.
 */
final class PlanUsage extends Model
{
    /** Трансляций в аккаунте. */
    public readonly int $streams;

    /** Из них заморожено: больше, чем позволяет тариф. */
    public readonly int $frozenStreams;

    /** Эфиров сейчас. */
    public readonly int $liveStreams;

    /** Минут в эфире в этом месяце (календарный месяц UTC). */
    public readonly int $monthlyMinutes;

    protected function hydrate(array $data): void
    {
        $this->streams = self::int($data, 'streams');
        $this->frozenStreams = self::int($data, 'frozenStreams');
        $this->liveStreams = self::int($data, 'liveStreams');
        $this->monthlyMinutes = self::int($data, 'monthlyMinutes');
    }
}
