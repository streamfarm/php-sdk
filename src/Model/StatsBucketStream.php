<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A stream's time on air in a day or month.
 *
 * The API document's `Stats.buckets[].streams[]`.
 */
final class StatsBucketStream extends Model
{
    /** Трансляция; `null` — удалённые. */
    public readonly ?string $uuid;

    /** Время в эфире, секунд. */
    public readonly int $seconds;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::stringOrNull($data, 'uuid');
        $this->seconds = self::int($data, 'seconds');
    }
}
