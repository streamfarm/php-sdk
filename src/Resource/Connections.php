<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Connection;

/** The account's social network connections (`connections:read`). */
final class Connections extends Resource
{
    /**
     * Which platforms can be added without a server and key.
     *
     * @return list<Connection>
     */
    public function list(): array
    {
        return $this->items(Connection::class, 'GET', '/connections');
    }
}
