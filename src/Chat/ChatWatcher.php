<?php

declare(strict_types=1);

namespace StreamFarm\Chat;

use StreamFarm\Exception\ConnectionException;
use StreamFarm\Exception\RateLimitException;
use StreamFarm\Exception\ServerException;
use StreamFarm\Exception\ValidationException;
use StreamFarm\Http\Transport;
use StreamFarm\Model\Comment;
use StreamFarm\Model\DeletedComment;

/**
 * Follows a stream's chat for `comments->watch()`: every new comment once,
 * in the order StreamFarm got them, and the streamer's deletions.
 *
 * With an API that has the `after` cursor (its comments carry `receivedAt`)
 * it reads on from the last comment of each answer, which also brings the
 * comments stored up to 5 s before it;
 * with one that hasn't, by `since` — the platforms' own times, which come
 * late from YouTube and VK — reaching 2 minutes back. Comments met again are
 * dropped by uuid.
 *
 * @internal
 */
final class ChatWatcher
{
    /** The most a read takes: a full page means more are waiting. */
    public const PAGE_LIMIT = 500;
    /** How far a read by `since` reaches back behind the newest, ms. */
    public const SINCE_LOOKBACK_MS = 120_000;
    /** How long a comment given is remembered behind the newest, ms: beyond the API's 5 s reach-back. */
    private const REMEMBER_MS = 60_000;
    /** The longest pause after errors in a row, s. */
    private const MAX_ERROR_PAUSE = 60.0;
    /** The shortest pause after an error, s: an interval of 0 mustn't turn an outage into a loop of requests. */
    private const MIN_ERROR_PAUSE = 1.0;
    /** How many of the latest comments given a lost cursor falls back to. */
    private const CURSOR_FALLBACKS = 3;
    /** How far deletions are read back behind the last one: a deletion's write can become visible late, ms. */
    private const DELETIONS_LOOKBACK_MS = 5_000;

    /** @var 'after'|'since'|'unknown' */
    private string $mode = 'unknown';
    private ?string $cursor = null;
    /** @var array<string, float> comments given: uuid → the time they are ordered by, ms */
    private array $given = [];
    private float $newestGiven = 0;
    private float $newestPublished = 0;
    private ?string $nextPageSince = null;
    /** @var array<string, float> */
    private array $deletedGiven = [];
    private ?\DateTimeImmutable $deletedCursor = null;

    /** @var \Closure(float): void */
    private readonly \Closure $sleep;
    /** @var (\Closure(\Throwable): void)|null */
    private readonly ?\Closure $onError;
    /** @var (\Closure(): bool)|null */
    private readonly ?\Closure $stop;

    /**
     * @param list<string>|null                 $platformTypes
     * @param callable(float): void             $sleep
     * @param (callable(\Throwable): void)|null $onError
     * @param (callable(): bool)|null           $stop
     */
    public function __construct(
        private readonly ChatSource $source,
        private readonly string $streamId,
        private readonly float $interval,
        private readonly ?array $platformTypes,
        private readonly bool $includeHistory,
        private readonly int $historyLimit,
        private readonly bool $deletions,
        callable $sleep,
        ?callable $onError = null,
        ?callable $stop = null,
    ) {
        $this->sleep = $sleep(...);
        $this->onError = null === $onError ? null : $onError(...);
        $this->stop = null === $stop ? null : $stop(...);
    }

    /**
     * @return \Generator<int, ChatEvent>
     */
    public function run(): \Generator
    {
        // The start in steps, so that a step that failed is the only one done again.
        $history = null;
        $deletionsStarted = !$this->deletions;
        $started = false;
        $failures = 0;
        for (;;) {
            $events = [];
            $more = false;
            $pause = $this->interval;
            try {
                if (!$started) {
                    if (null === $history) {
                        $history = $this->readLatest();
                        $this->fresh($history);
                    }
                    if (!$deletionsStarted) {
                        $this->readDeletions();
                        $deletionsStarted = true;
                    }
                    $started = true;
                    if ($this->includeHistory) {
                        foreach ($history as $comment) {
                            $events[] = ChatEvent::comment($comment);
                        }
                    }
                } else {
                    [$comments, $more] = $this->readComments();
                    foreach ($comments as $comment) {
                        $events[] = ChatEvent::comment($comment);
                    }
                    if ($this->deletions) {
                        [$deleted, $moreDeleted] = $this->readDeletions();
                        $more = $more || $moreDeleted;
                        foreach ($deleted as $row) {
                            $events[] = ChatEvent::deleted($row->uuid, $row->deletedAt);
                        }
                    }
                }
                $failures = 0;
            } catch (ConnectionException|ServerException|RateLimitException $error) {
                if (null !== $this->onError) {
                    ($this->onError)($error);
                }
                $more = false;
                ++$failures;
                $pause = min(self::MAX_ERROR_PAUSE, max(self::MIN_ERROR_PAUSE, $this->interval) * 2 ** $failures);
                if ($error instanceof RateLimitException) {
                    $pause = max($pause, (float) ($error->getRetryAfter() ?? 1));
                }
            }
            foreach ($events as $event) {
                yield $event;
            }
            if (null !== $this->stop && ($this->stop)()) {
                return;
            }
            if (!$more) {
                ($this->sleep)($pause);
            }
        }
    }

    /**
     * The newest comments, as at the start: while the API's way is unknown or the cursor was lost.
     *
     * @return list<Comment>
     */
    private function readLatest(): array
    {
        $comments = $this->source->list($this->streamId, limit: $this->historyLimit, platformTypes: $this->platformTypes);
        $this->settle($comments);

        return $comments;
    }

    /**
     * The next comments, and whether the page was full (read on at once).
     *
     * @return array{list<Comment>, bool}
     */
    private function readComments(): array
    {
        if ('after' === $this->mode && null !== $this->cursor) {
            // The cursor's comment can go (its platform's connection was
            // removed, or it outlived its keeping): then the latest comments
            // given, newest first, are the cursor instead.
            $given = $this->given;
            unset($given[$this->cursor]);
            arsort($given);
            $candidates = [$this->cursor, ...\array_slice(array_map('strval', array_keys($given)), 0, self::CURSOR_FALLBACKS)];
            $page = null;
            foreach ($candidates as $candidate) {
                try {
                    $page = $this->source->list($this->streamId, after: $candidate, limit: self::PAGE_LIMIT, platformTypes: $this->platformTypes);
                    $this->cursor = $candidate;
                    break;
                } catch (ValidationException) {
                }
            }
            if (null === $page) {
                // None is left: the newest again, without those older than what was given.
                $floor = $this->newestGiven - self::REMEMBER_MS;
                $this->mode = 'unknown';
                $this->cursor = null;
                $latest = array_values(array_filter($this->readLatest(), static fn(Comment $comment): bool => self::ms($comment->receivedAt) >= $floor));

                return [$this->fresh($latest), false];
            }
            // The answer: comments stored up to 5 s before the cursor, the cursor,
            // then up to PAGE_LIMIT stored after it. Its last is the next cursor.
            $later = \count($page);
            foreach ($page as $index => $comment) {
                if ($comment->uuid === $this->cursor) {
                    $later = \count($page) - $index - 1;
                    break;
                }
            }
            $comments = $this->fresh($page);
            if ([] !== $page) {
                $this->cursor = $page[\count($page) - 1]->uuid;
            }

            return [$comments, $later >= self::PAGE_LIMIT];
        }
        if ('since' === $this->mode) {
            $since = $this->nextPageSince ?? Transport::isoTime(self::fromMs(max(0, $this->newestPublished - self::SINCE_LOOKBACK_MS)));
            $page = $this->source->list($this->streamId, since: $since, limit: self::PAGE_LIMIT, platformTypes: $this->platformTypes);
            $full = self::PAGE_LIMIT === \count($page);
            $this->nextPageSince = null;
            if ($full) {
                // Comments of the page's last millisecond may not all have fit:
                // the next page starts a millisecond before it, unless this page
                // started there too (a whole page of one millisecond).
                $last = self::ms($page[\count($page) - 1]->publishedAt);
                $sinceMs = (float) (new \DateTimeImmutable($since))->format('U.v') * 1000;
                $this->nextPageSince = Transport::isoTime(self::fromMs($last - 1 > $sinceMs ? $last - 1 : $last));
            }
            // Comments with receivedAt: the API has `after` now (it was updated meanwhile).
            foreach ($page as $comment) {
                if (null !== $comment->receivedAt) {
                    $this->settle($page);
                    break;
                }
            }

            return [$this->fresh($page), $full];
        }

        return [$this->fresh($this->readLatest()), false];
    }

    /**
     * Picks how to read on from comments read: their receivedAt says the API has `after`.
     *
     * @param list<Comment> $comments
     */
    private function settle(array $comments): void
    {
        if ([] === $comments) {
            return;
        }
        $last = null;
        foreach ($comments as $comment) {
            if (null === $comment->receivedAt) {
                continue;
            }
            if (null === $last) {
                $last = $comment;
                continue;
            }
            [$a, $b] = [self::ms($comment->receivedAt), self::ms($last->receivedAt)];
            if ($a > $b || ($a === $b && strcmp($comment->uuid, $last->uuid) > 0)) {
                $last = $comment;
            }
        }
        if (null !== $last) {
            $this->mode = 'after';
            $this->cursor = $last->uuid;
        } elseif ('unknown' === $this->mode) {
            $this->mode = 'since';
        }
    }

    /**
     * The comments not given yet, remembered as given.
     *
     * @param list<Comment> $comments
     *
     * @return list<Comment>
     */
    private function fresh(array $comments): array
    {
        $result = [];
        foreach ($comments as $comment) {
            $this->newestPublished = max($this->newestPublished, self::ms($comment->publishedAt));
            if (isset($this->given[$comment->uuid])) {
                continue;
            }
            $at = 'after' === $this->mode ? self::ms($comment->receivedAt) : self::ms($comment->publishedAt);
            $this->given[$comment->uuid] = $at;
            $this->newestGiven = max($this->newestGiven, $at);
            $result[] = $comment;
        }
        // Forget what the next reads can't return.
        $floor = $this->newestGiven - ('after' === $this->mode ? self::REMEMBER_MS : self::SINCE_LOOKBACK_MS + self::REMEMBER_MS);
        $this->given = array_filter($this->given, static fn(float $at): bool => $at >= $floor);

        return $result;
    }

    /**
     * Deletions not given yet, and whether the page was full.
     *
     * @return array{list<DeletedComment>, bool}
     */
    private function readDeletions(): array
    {
        // Read back a little behind the last deletion (those given are dropped):
        // two in one millisecond across a page, or a write visible late.
        $page = null === $this->deletedCursor
            ? $this->source->listDeleted($this->streamId, limit: 100)
            : $this->source->listDeleted($this->streamId, since: self::fromMs(self::ms($this->deletedCursor) - self::DELETIONS_LOOKBACK_MS), limit: self::PAGE_LIMIT);
        $deleted = [];
        foreach ($page as $row) {
            if (!isset($this->deletedGiven[$row->uuid])) {
                $deleted[] = $row;
            }
            $this->deletedGiven[$row->uuid] = self::ms($row->deletedAt);
            if (null === $this->deletedCursor || $row->deletedAt > $this->deletedCursor) {
                $this->deletedCursor = $row->deletedAt;
            }
        }
        $floor = self::ms($this->deletedCursor) - self::REMEMBER_MS;
        $this->deletedGiven = array_filter($this->deletedGiven, static fn(float $at): bool => $at >= $floor);

        return [$deleted, self::PAGE_LIMIT === \count($page) && [] !== $deleted];
    }

    private static function ms(?\DateTimeImmutable $time): float
    {
        return null === $time ? 0.0 : (float) $time->format('U.v') * 1000;
    }

    private static function fromMs(float $ms): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@' . \sprintf('%.3F', $ms / 1000)))->setTimezone(new \DateTimeZone('UTC'));
    }
}
