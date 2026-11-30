<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Region;

/** The regions a stream can be made in. Any key may read them. */
final class Regions extends Resource
{
    /**
     * @return list<Region>
     */
    public function list(): array
    {
        return $this->items(Region::class, 'GET', '/regions');
    }
}
