<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Platform;

/**
 * Where a stream is pushed: social platforms and RTMP servers.
 *
 * @phpstan-type PlatformCreate array{type: string, server?: string, key?: string, chat?: string}
 */
final class Platforms extends Resource
{
    /**
     * The stream's platforms and their state, without keys (`platforms:read`).
     *
     * @return list<Platform>
     */
    public function list(string $streamId): array
    {
        return $this->items(Platform::class, 'GET', self::path($streamId));
    }

    /**
     * Adds a platform (`platforms:write`); a live stream starts pushing to it
     * at once. VK, VK Видео Live and YouTube take nothing but `type` (they use
     * the account's connection), Telegram takes `chat`, OK, Twitch and
     * GoodGame may take `key` (else the one saved in the account), the others
     * need `server` and `key`.
     *
     * @param PlatformCreate $params `type`: StreamFarm\PlatformType
     */
    public function add(string $streamId, array $params): Platform
    {
        return $this->item(Platform::class, 'POST', self::path($streamId), body: $params);
    }

    /** A new server and key; a live platform restarts on them (`platforms:write`). */
    public function setDestination(string $streamId, string $platformId, string $server, string $key): Platform
    {
        return $this->item(Platform::class, 'PUT', self::path($streamId, $platformId) . '/destination', body: ['server' => $server, 'key' => $key]);
    }

    /** Pushes to the platform whenever the stream is live (`platforms:write`). */
    public function enable(string $streamId, string $platformId): Platform
    {
        return $this->item(Platform::class, 'POST', self::path($streamId, $platformId) . '/enable');
    }

    /** Stops pushing to the platform; it stays in the list (`platforms:write`). */
    public function disable(string $streamId, string $platformId): Platform
    {
        return $this->item(Platform::class, 'POST', self::path($streamId, $platformId) . '/disable');
    }

    /** Removes the platform from the stream (`platforms:write`). */
    public function delete(string $streamId, string $platformId): void
    {
        $this->transport->request('DELETE', self::path($streamId, $platformId));
    }

    private static function path(string $streamId, ?string $platformId = null): string
    {
        return '/streams/' . self::segment($streamId, 'streamId') . '/platforms'
            . (null === $platformId ? '' : '/' . self::segment($platformId, 'platformId'));
    }
}
