<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A stream's studio room.
 *
 * The API document's `Studio`.
 */
final class Studio extends Model
{
    /**
     * Регион трансляции принимает гостей; `false` — эфир из браузера там выключен или нет сервера комнат, в
     * комнате никого быть не может.
     */
    public readonly bool $available;

    /**
     * @var list<StudioParticipant>
     */
    public readonly array $participants;

    /**
     * @var list<StudioInvite>
     */
    public readonly array $invites;

    protected function hydrate(array $data): void
    {
        $this->available = self::bool($data, 'available');
        $this->participants = self::models($data, 'participants', StudioParticipant::class);
        $this->invites = self::models($data, 'invites', StudioInvite::class);
    }
}
