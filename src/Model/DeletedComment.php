<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A comment the streamer deleted.
 *
 * The API document's `DeletedComment`.
 */
final class DeletedComment extends Model
{
    /** Id комментария. */
    public readonly string $uuid;

    /** Когда стример его удалил. */
    public readonly \DateTimeImmutable $deletedAt;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->deletedAt = self::date($data, 'deletedAt');
    }
}
