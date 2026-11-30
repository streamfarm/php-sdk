<?php

declare(strict_types=1);

namespace StreamFarm\Chat;

use StreamFarm\Model\Comment;
use StreamFarm\Model\DeletedComment;

/**
 * The comment reads the chat watcher makes: Comments' list and listDeleted.
 *
 * @internal
 */
interface ChatSource
{
    /**
     * @param list<string>|null $platformTypes
     *
     * @return list<Comment>
     */
    public function list(string $streamId, ?string $after = null, \DateTimeInterface|string|null $since = null, ?int $limit = null, ?array $platformTypes = null): array;

    /**
     * @return list<DeletedComment>
     */
    public function listDeleted(string $streamId, \DateTimeInterface|string|null $since = null, ?int $limit = null): array;
}
