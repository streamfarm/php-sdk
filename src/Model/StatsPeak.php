<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The most viewers of the period.
 *
 * The API document's `Stats.totals.peak`.
 */
final class StatsPeak extends Model
{
    /** Зрителей: пик плеера StreamFarm плюс пик каждой площадки — сколько смотрели одновременно, примерно. */
    public readonly int $viewers;

    /** Когда начался эфир. */
    public readonly \DateTimeImmutable $startedAt;

    /** Трансляция; `null` — удалена. */
    public readonly ?StreamRef $stream;

    protected function hydrate(array $data): void
    {
        $this->viewers = self::int($data, 'viewers');
        $this->startedAt = self::date($data, 'startedAt');
        $this->stream = self::modelOrNull($data, 'stream', StreamRef::class);
    }
}
