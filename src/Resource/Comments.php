<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Chat\ChatEvent;
use StreamFarm\Chat\ChatSource;
use StreamFarm\Chat\ChatWatcher;
use StreamFarm\Http\Transport;
use StreamFarm\Model\Comment;
use StreamFarm\Model\CommentCounts;
use StreamFarm\Model\DeletedComment;

/** A stream's chat: comments from every platform. The unified chat comes with the paid tariffs, Pro and Pro+. */
final class Comments extends Resource implements ChatSource
{
    /** @var \Closure(float): void */
    private readonly \Closure $sleep;

    /**
     * @param callable(float): void $sleep
     */
    public function __construct(Transport $transport, callable $sleep)
    {
        parent::__construct($transport);
        $this->sleep = $sleep(...);
    }

    /**
     * Comments, oldest first (`comments:read`). Without `$after` or `$since`,
     * the latest `$limit`. To follow the chat, use watch(), or pass the last
     * comment of the previous answer as `$after`: the answer is then in the
     * order StreamFarm got the comments — up to 50 stored 5 s before it,
     * itself, and up to `$limit` after it; drop the ones you have, and its
     * last comment is the next `$after`.
     *
     * @param string|null                    $after         the last comment's uuid of the previous answer (by `receivedAt`)
     * @param \DateTimeInterface|string|null $since         only those published after it (the platform's time); not with `$after`
     * @param int|null                       $limit         up to 500; 100 by default
     * @param list<string>|null              $platformTypes only from these kinds of platform (StreamFarm\PlatformType)
     *
     * @return list<Comment>
     */
    public function list(string $streamId, ?string $after = null, \DateTimeInterface|string|null $since = null, ?int $limit = null, ?array $platformTypes = null): array
    {
        return $this->items(Comment::class, 'GET', self::path($streamId), [
            'after' => $after, 'since' => $since, 'limit' => $limit, 'platformType' => $platformTypes,
        ]);
    }

    /**
     * Comments the streamer deleted, to drop them from a copy of the chat (`comments:read`).
     *
     * @param \DateTimeInterface|string|null $since only those deleted after it: pass the last `deletedAt` you got
     *
     * @return list<DeletedComment>
     */
    public function listDeleted(string $streamId, \DateTimeInterface|string|null $since = null, ?int $limit = null): array
    {
        return $this->items(DeletedComment::class, 'GET', self::path($streamId) . '/deleted', ['since' => $since, 'limit' => $limit]);
    }

    /**
     * How many comments the chat has, in all and by kind of platform (`comments:read`).
     *
     * @param \DateTimeInterface|string|null $since         count those published from then on, e.g. the broadcast's `session->startedAt`
     * @param list<string>|null              $platformTypes
     */
    public function counts(string $streamId, \DateTimeInterface|string|null $since = null, ?array $platformTypes = null): CommentCounts
    {
        /** @var array<string, mixed> $answer */
        $answer = $this->transport->request('GET', self::path($streamId) . '/counts', ['since' => $since, 'platformType' => $platformTypes]) ?? [];

        return new CommentCounts($answer);
    }

    /** Deletes a comment on its platform and returns it, deleted (`comments:moderate`). */
    public function delete(string $streamId, string $commentId): Comment
    {
        return $this->item(Comment::class, 'DELETE', self::path($streamId) . '/' . self::segment($commentId, 'commentId'));
    }

    /**
     * Bans the comment's author on its platform: for `$durationSec` (a timeout), or for good without it (`comments:moderate`).
     */
    public function ban(string $streamId, string $commentId, ?int $durationSec = null): void
    {
        // Always a JSON body: the API reads no body as a ban for good, and so does `{}`.
        $body = null === $durationSec ? [] : ['durationSec' => $durationSec];
        $this->transport->request('POST', self::path($streamId) . '/' . self::segment($commentId, 'commentId') . '/ban', body: $body);
    }

    /**
     * Follows the chat: `foreach ($sf->comments->watch($id) as $event)` gives
     * each new comment once and the streamer's deletions, until you break
     * out or `$stop` says so (`comments:read`).
     *
     * @param float                             $interval       seconds between reads; 5 by default (with deletions, 24 requests a minute of the key's 120)
     * @param list<string>|null                 $platformTypes  only comments from these kinds of platform
     * @param bool                              $includeHistory give the chat's latest `$historyLimit` comments first
     * @param bool                              $deletions      also give `deleted` events
     * @param (callable(\Throwable): void)|null $onError        told of an error the watch rides out (no answer, a server error, the request limit); it then tries again after a pause that doubles with each error in a row, up to a minute
     * @param (callable(): bool)|null           $stop           asked after each read: true ends the watch
     *
     * @return \Generator<int, ChatEvent>
     */
    public function watch(
        string $streamId,
        float $interval = 5.0,
        ?array $platformTypes = null,
        bool $includeHistory = false,
        int $historyLimit = 100,
        bool $deletions = true,
        ?callable $onError = null,
        ?callable $stop = null,
    ): \Generator {
        self::segment($streamId, 'streamId');
        $watcher = new ChatWatcher($this, $streamId, $interval, $platformTypes, $includeHistory, $historyLimit, $deletions, $this->sleep, $onError, $stop);

        return $watcher->run();
    }

    private static function path(string $streamId): string
    {
        return '/streams/' . self::segment($streamId, 'streamId') . '/comments';
    }
}
