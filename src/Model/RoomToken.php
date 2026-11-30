<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The host's token for the studio's room (LiveKit).
 *
 * The API document's `RoomToken`.
 */
final class RoomToken extends Model
{
    /** Адрес сервера комнат (LiveKit) для клиента: `wss://…`. */
    public readonly string $url;

    /** Токен LiveKit, действует час: в комнате LiveKit сам выдаёт клиенту свежие. */
    public readonly string $token;

    /** Под кем войдёт клиент. */
    public readonly string $identity;

    /** Комната трансляции: `stream:<id трансляции>`. */
    public readonly string $room;

    protected function hydrate(array $data): void
    {
        $this->url = self::string($data, 'url');
        $this->token = self::string($data, 'token');
        $this->identity = self::string($data, 'identity');
        $this->room = self::string($data, 'room');
    }
}
