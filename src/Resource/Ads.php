<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Ad;

/**
 * A stream's ads (with the advertiser and ERID the law asks for).
 *
 * @phpstan-type AdCreate array{title: string, advertiser?: string|null, erid?: string|null}
 * @phpstan-type AdUpdate array{title?: string, advertiser?: string|null, erid?: string|null}
 */
final class Ads extends Resource
{
    /**
     * @return list<Ad>
     */
    public function list(string $streamId): array
    {
        return $this->items(Ad::class, 'GET', self::path($streamId));
    }

    /**
     * Adds an ad, off air (`ads:write`). To show it, it needs `advertiser` and `erid`.
     *
     * @param AdCreate $params
     */
    public function create(string $streamId, array $params): Ad
    {
        return $this->item(Ad::class, 'POST', self::path($streamId), body: $params);
    }

    /**
     * Changes the given fields; `null` clears the advertiser or the ERID (`ads:write`).
     *
     * @param AdUpdate $params
     */
    public function update(string $streamId, string $adId, array $params): Ad
    {
        return $this->item(Ad::class, 'PATCH', self::path($streamId, $adId), body: $params);
    }

    /** Deletes an ad that isn't on air: hide it first, or ConflictException `ad_on_air` (`ads:write`). */
    public function delete(string $streamId, string $adId): void
    {
        $this->transport->request('DELETE', self::path($streamId, $adId));
    }

    private static function path(string $streamId, ?string $adId = null): string
    {
        return '/streams/' . self::segment($streamId, 'streamId') . '/ads' . (null === $adId ? '' : '/' . self::segment($adId, 'adId'));
    }
}
