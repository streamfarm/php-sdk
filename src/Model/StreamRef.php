<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A stream, by id and name.
 *
 * The API document's `Stats.totals.peak.stream`, `Broadcast.stream`.
 */
final class StreamRef extends Model
{
    public readonly string $uuid;

    /** Название. */
    public readonly string $name;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->name = self::string($data, 'name');
    }
}
