<?php

declare(strict_types=1);

namespace StreamFarm\Chat;

use StreamFarm\Model\Comment;

/** What `comments->watch()` gives: a new comment, or one the streamer deleted. */
final class ChatEvent
{
    public const COMMENT = 'comment';
    public const DELETED = 'deleted';

    private function __construct(
        /** `comment` or `deleted`. */
        public readonly string $type,
        /** The comment's uuid. */
        public readonly string $uuid,
        /** The new comment; null for a deletion. */
        public readonly ?Comment $comment,
        /** When the streamer deleted it; null for a new comment. */
        public readonly ?\DateTimeImmutable $deletedAt,
    ) {}

    public static function comment(Comment $comment): self
    {
        return new self(self::COMMENT, $comment->uuid, $comment, null);
    }

    public static function deleted(string $uuid, \DateTimeImmutable $deletedAt): self
    {
        return new self(self::DELETED, $uuid, null, $deletedAt);
    }
}
