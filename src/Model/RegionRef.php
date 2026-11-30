<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A stream's region.
 *
 * The API document's `Stream.region`.
 */
final class RegionRef extends Model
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
