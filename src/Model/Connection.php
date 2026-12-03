<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A social network connection of the account (no tokens).
 *
 * The API document's `Connection`.
 */
final class Connection extends Model
{
    /** Соцсеть: `vk`, `vklive`, `ok`, `youtube`, `twitch`, `goodgame`, `telegram`… */
    public readonly ?string $type;

    /** Вход выполнен: площадки этого типа добавляются без сервера и ключа. */
    public readonly bool $connected;

    /** Имя аккаунта в соцсети. */
    public readonly ?string $name;

    /** Аватар. */
    public readonly ?string $avatar;

    /** Для OK, Twitch и GoodGame: сохранены сервер и ключ. */
    public readonly bool $streamKeySaved;

    /**
     * С этого времени соцсеть не продлевает токен доступа подключения (её сервер не отвечал или отвечал
     * ошибкой): StreamFarm не может к ней обращаться. `null` — токен действует.
     */
    public readonly ?\DateTimeImmutable $tokenExpiredSince;

    protected function hydrate(array $data): void
    {
        $this->type = self::stringOrNull($data, 'type');
        $this->connected = self::bool($data, 'connected');
        $this->name = self::stringOrNull($data, 'name');
        $this->avatar = self::stringOrNull($data, 'avatar');
        $this->streamKeySaved = self::bool($data, 'streamKeySaved');
        $this->tokenExpiredSince = self::dateOrNull($data, 'tokenExpiredSince');
    }
}
