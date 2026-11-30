<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The platform a comment came from.
 *
 * The API document's `Comment.platform`.
 */
final class CommentPlatform extends Model
{
    public readonly ?string $uuid;

    /** Площадка, откуда комментарий. */
    public readonly ?string $type;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::stringOrNull($data, 'uuid');
        $this->type = self::stringOrNull($data, 'type');
    }
}
