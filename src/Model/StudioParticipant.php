<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * Someone in the studio room.
 *
 * The API document's `StudioParticipant`.
 */
final class StudioParticipant extends Model
{
    /** Кто это в комнате: `host-<id аккаунта>` у ведущего, `guest-<id ссылки>-<номер входа>` у гостя. */
    public readonly string $identity;

    /** Имя, которое видят остальные. */
    public readonly string $name;

    /** `host` — ведущий (владелец трансляции), `guest` — гость по ссылке. Values: `host`, `guest`. */
    public readonly string $role;

    /** Ссылка, по которой вошёл гость; `null` у ведущего. */
    public readonly ?string $inviteUuid;

    /** В кадре эфира; остальные ждут в закулисье. Ведущий в кадре всегда. */
    public readonly bool $onStage;

    /** Когда вошёл. */
    public readonly ?\DateTimeImmutable $joinedAt;

    /** Камера включена. */
    public readonly bool $video;

    /** Микрофон включён. */
    public readonly bool $audio;

    /** Показывает экран. */
    public readonly bool $screen;

    protected function hydrate(array $data): void
    {
        $this->identity = self::string($data, 'identity');
        $this->name = self::string($data, 'name');
        $this->role = self::string($data, 'role');
        $this->inviteUuid = self::stringOrNull($data, 'inviteUuid');
        $this->onStage = self::bool($data, 'onStage');
        $this->joinedAt = self::dateOrNull($data, 'joinedAt');
        $this->video = self::bool($data, 'video');
        $this->audio = self::bool($data, 'audio');
        $this->screen = self::bool($data, 'screen');
    }
}
