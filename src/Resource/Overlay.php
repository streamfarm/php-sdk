<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Overlay as OverlayState;

/** The ad overlay of a live, transcoded stream. */
final class Overlay extends Resource
{
    /** The ad on air and how long it has left (`ads:read`). */
    public function get(string $streamId): OverlayState
    {
        return $this->item(OverlayState::class, 'GET', self::path($streamId));
    }

    /**
     * Puts an ad on air for `$durationSec` (by default the ad's own) (`overlay:write`).
     * The stream must be live and transcoded, with paid promotion on.
     */
    public function show(string $streamId, string $adUuid, ?int $durationSec = null): OverlayState
    {
        $body = ['adUuid' => $adUuid];
        if (null !== $durationSec) {
            $body['durationSec'] = $durationSec;
        }

        return $this->item(OverlayState::class, 'POST', self::path($streamId) . '/show', body: $body);
    }

    /** Takes the ad off air; nothing on air is fine too (`overlay:write`). */
    public function hide(string $streamId): OverlayState
    {
        return $this->item(OverlayState::class, 'POST', self::path($streamId) . '/hide');
    }

    private static function path(string $streamId): string
    {
        return '/streams/' . self::segment($streamId, 'streamId') . '/overlay';
    }
}
