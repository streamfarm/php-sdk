<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A stream's part in the period.
 *
 * The API document's `Stats.streams[]`.
 */
final class StatsStream extends Model
{
    /** Трансляция; `null` — удалённые вместе. */
    public readonly ?string $uuid;

    /** Название; `null` у удалённых. */
    public readonly ?string $name;

    /** Время в эфире, секунд. */
    public readonly int $seconds;

    /** Эфиров. */
    public readonly int $broadcasts;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::stringOrNull($data, 'uuid');
        $this->name = self::stringOrNull($data, 'name');
        $this->seconds = self::int($data, 'seconds');
        $this->broadcasts = self::int($data, 'broadcasts');
    }
}
