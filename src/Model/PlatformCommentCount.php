<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * Comments of one kind of platform.
 *
 * The API document's `CommentCounts.platforms[]`.
 */
final class PlatformCommentCount extends Model
{
    /** Вид площадки: `twitch`, `youtube`, … */
    public readonly string $type;

    /** Комментариев с площадок этого вида. */
    public readonly int $count;

    protected function hydrate(array $data): void
    {
        $this->type = self::string($data, 'type');
        $this->count = self::int($data, 'count');
    }
}
