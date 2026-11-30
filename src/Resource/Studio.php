<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Exception\UnexpectedResponseException;
use StreamFarm\Model\RoomToken;
use StreamFarm\Model\Studio as StudioRoom;
use StreamFarm\Model\StudioInvite;
use StreamFarm\Model\StudioInviteCreated;
use StreamFarm\Model\StudioParticipant;

/** A stream's studio room: guests and their invitations. */
final class Studio extends Resource
{
    /** Whether the room can have guests, who is in it and the invitations (`studio:read`). */
    public function get(string $streamId): StudioRoom
    {
        $answer = $this->transport->request('GET', self::path($streamId));
        if (null === $answer) {
            throw new UnexpectedResponseException('The answer is empty (GET ' . self::path($streamId) . ')');
        }

        /** @var array<string, mixed> $answer */
        return new StudioRoom($answer);
    }

    /**
     * Who is in the room, on stage and backstage (`studio:read`).
     *
     * @return list<StudioParticipant>
     */
    public function participants(string $streamId): array
    {
        return $this->items(StudioParticipant::class, 'GET', self::path($streamId) . '/participants');
    }

    /** Removes a guest from the room; a personal link is revoked with them (`studio:write`). */
    public function removeParticipant(string $streamId, string $identity): void
    {
        $this->transport->request('DELETE', self::path($streamId) . '/participants/' . self::segment($identity, 'identity'));
    }

    /**
     * The invitations; their links only for a key with `studio:write` (`studio:read`).
     *
     * @return list<StudioInvite>
     */
    public function invites(string $streamId): array
    {
        return $this->items(StudioInvite::class, 'GET', self::path($streamId) . '/invites');
    }

    /**
     * Makes an invitation and returns it with the guest's link (`studio:write`).
     *
     * @param string|null $label          who it is for: the host sees it in the list, the guest on the page they join from
     * @param int|null    $maxUses        how many may join by it: 1 (by default) is a personal link
     * @param int|null    $expiresInHours how long it works
     */
    public function createInvite(string $streamId, ?string $label = null, ?int $maxUses = null, ?int $expiresInHours = null): StudioInviteCreated
    {
        $body = array_filter(['label' => $label, 'maxUses' => $maxUses, 'expiresInHours' => $expiresInHours], static fn($value): bool => null !== $value);
        $answer = $this->transport->request('POST', self::path($streamId) . '/invites', body: $body);
        if (null === $answer) {
            throw new UnexpectedResponseException('The answer is empty (POST ' . self::path($streamId) . '/invites)');
        }

        /** @var array<string, mixed> $answer */
        return new StudioInviteCreated($answer);
    }

    /** Revokes an invitation: its link lets nobody in any more (`studio:write`). */
    public function revokeInvite(string $streamId, string $inviteId): void
    {
        $this->transport->request('DELETE', self::path($streamId) . '/invites/' . self::segment($inviteId, 'inviteId'));
    }

    /** The host's token for the room, for a program that makes the frame itself (`studio:write`). */
    public function hostToken(string $streamId): RoomToken
    {
        return $this->item(RoomToken::class, 'POST', self::path($streamId) . '/token');
    }

    private static function path(string $streamId): string
    {
        return '/streams/' . self::segment($streamId, 'streamId') . '/studio';
    }
}
