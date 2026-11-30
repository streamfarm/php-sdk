<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * An invitation just made: the invitation and the guest's link.
 *
 * The API document's `StudioInviteCreated` (its `item` is `invite` here).
 */
final class StudioInviteCreated extends Model
{
    public readonly StudioInvite $invite;

    /** Ссылка для гостя: `https://studio.streamfarm.ru/join/<token>`. */
    public readonly string $url;

    protected function hydrate(array $data): void
    {
        $this->invite = self::model($data, 'item', StudioInvite::class);
        $this->url = self::string($data, 'url');
    }
}
