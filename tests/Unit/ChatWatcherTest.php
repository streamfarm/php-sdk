<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Unit;

use StreamFarm\Chat\ChatEvent;
use StreamFarm\Chat\ChatSource;
use StreamFarm\Chat\ChatWatcher;
use StreamFarm\Exception\ApiException;
use StreamFarm\Exception\PermissionException;
use StreamFarm\Exception\RateLimitException;
use StreamFarm\Exception\ServerException;
use StreamFarm\Http\Transport;
use StreamFarm\Model\Comment;
use StreamFarm\Model\DeletedComment;

/**
 * The chat as the API serves it: `after` reads by the time comments were
 * stored, reaching back 5 s; `since` by the platforms' times; neither: the
 * newest. `withAfter = false` is an API before the cursor by arrival: no
 * receivedAt in the answers, `after` ignored.
 */
class FakeChat implements ChatSource
{
    /** @var list<array<string, mixed>> */
    public array $comments = [];
    /** @var list<array{uuid: string, deletedAt: string}> */
    public array $deleted = [];
    public bool $withAfter = true;
    /** @var list<array{after: ?string, since: ?string, limit: ?int, platformTypes: ?list<string>}> */
    public array $reads = [];
    /** @var \Closure(int): void */
    public \Closure $beforeRead;
    /** @var list<ApiException> */
    public array $failures = [];

    public function __construct()
    {
        $this->beforeRead = static function (int $read): void {};
    }

    public static function at(int $seconds): string
    {
        return gmdate('Y-m-d\TH:i:s', 1795_996_800 + $seconds) . '.000Z';
    }

    /**
     * @return array<string, mixed>
     */
    public static function comment(string $uuid, int $published, ?int $received = null, string $platform = 'twitch'): array
    {
        return [
            'uuid' => $uuid, 'platform' => ['uuid' => null, 'type' => $platform], 'author' => "author-$uuid", 'authorId' => null,
            'avatar' => null, 'message' => "message $uuid", 'fragments' => null, 'publishedAt' => self::at($published),
            'receivedAt' => self::at($received ?? $published), 'isOwner' => false, 'isModerator' => false, 'isSponsor' => false, 'deletedAt' => null,
        ];
    }

    public static function error(int $status, string $code): ApiException
    {
        return ApiException::fromAnswer($status, $code, $code, null, 'GET', '/x', null, null, 0);
    }

    public function list(string $streamId, ?string $after = null, \DateTimeInterface|string|null $since = null, ?int $limit = null, ?array $platformTypes = null): array
    {
        $sinceText = $since instanceof \DateTimeInterface ? Transport::isoTime($since) : $since;
        $this->reads[] = ['after' => $after, 'since' => $sinceText, 'limit' => $limit, 'platformTypes' => $platformTypes];
        ($this->beforeRead)(\count($this->reads));
        $failure = array_shift($this->failures);
        if (null !== $failure) {
            throw $failure;
        }
        $limit ??= 100;
        $t = static fn(array $row, string $key): int => (int) strtotime(\is_string($row[$key] ?? null) ? $row[$key] : '');
        $rows = $this->comments;
        if (null !== $after && $this->withAfter) {
            $cursor = array_values(array_filter($rows, static fn(array $row): bool => $row['uuid'] === $after))[0] ?? null;
            if (null === $cursor) {
                throw self::error(400, 'bad_request');
            }
            // As the API: up to 50 stored 5 s before the cursor, the cursor, then up to `limit` after it.
            usort($rows, static fn(array $a, array $b): int => [$t($a, 'receivedAt'), $a['uuid']] <=> [$t($b, 'receivedAt'), $b['uuid']]);
            $at = (int) array_search($cursor, $rows, true);
            $before = array_filter(\array_slice($rows, 0, $at + 1), static fn(array $row): bool => $t($row, 'receivedAt') > $t($cursor, 'receivedAt') - 5);
            $rows = array_merge(\array_slice(array_values($before), -51), \array_slice($rows, $at + 1, $limit));
        } elseif (null !== $sinceText) {
            $from = (int) strtotime($sinceText);
            $rows = array_filter($rows, static fn(array $row): bool => $t($row, 'publishedAt') > $from);
            usort($rows, static fn(array $a, array $b): int => [$t($a, 'publishedAt'), $a['uuid']] <=> [$t($b, 'publishedAt'), $b['uuid']]);
            $rows = \array_slice($rows, 0, $limit);
        } else {
            usort($rows, static fn(array $a, array $b): int => [$t($b, 'publishedAt'), $b['uuid']] <=> [$t($a, 'publishedAt'), $a['uuid']]);
            $rows = array_reverse(\array_slice($rows, 0, $limit));
        }
        if (!$this->withAfter) {
            $rows = array_map(static function (array $row): array {
                unset($row['receivedAt']);

                return $row;
            }, $rows);
        }

        return array_map(static fn(array $row): Comment => new Comment($row), array_values($rows));
    }

    public function listDeleted(string $streamId, \DateTimeInterface|string|null $since = null, ?int $limit = null): array
    {
        $rows = $this->deleted;
        usort($rows, static fn(array $a, array $b): int => strcmp($a['deletedAt'], $b['deletedAt']));
        if (null !== $since) {
            $from = $since instanceof \DateTimeInterface ? $since->getTimestamp() : (int) strtotime($since);
            $rows = \array_slice(array_values(array_filter($rows, static fn(array $row): bool => (int) strtotime($row['deletedAt']) > $from)), 0, $limit ?? 100);
        } else {
            $rows = \array_slice($rows, -($limit ?? 100));
        }

        return array_map(static fn(array $row): DeletedComment => new DeletedComment($row), $rows);
    }
}

final class ChatWatcherTest extends TestCase
{
    private const STREAM = '7f3c9a1e-2b4d-4e6f-8a0b-1c2d3e4f5a6b';

    /** @var list<float> */
    private array $pauses = [];

    public function testGivesOnlyNewCommentsByDefaultAndTheHistoryFirstWithIncludeHistory(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0), FakeChat::comment('b', 1)], [2 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('c', 10)]);
        self::assertSame(['c'], self::uuids($this->take($chat, 1)));

        $chat = $this->chat([FakeChat::comment('a', 0), FakeChat::comment('b', 1)], [2 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('c', 10)]);
        self::assertSame(['a', 'b', 'c'], self::uuids($this->take($chat, 3, includeHistory: true)));
    }

    public function testReadsOnAfterTheLastCommentStoredAndGetsAYoutubeCommentThatCameLate(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [
            2 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('b', 10, 10),
            // Written on YouTube at 5 s, stored at 20 s: after b, by the platform's time before it.
            3 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('y', 5, 20, 'youtube'),
        ]);
        self::assertSame(['b', 'y'], self::uuids($this->take($chat, 2)));
        self::assertSame(['a', 'b'], [$chat->reads[1]['after'], $chat->reads[2]['after']]);
        self::assertSame(ChatWatcher::PAGE_LIMIT, $chat->reads[1]['limit']);
    }

    public function testGivesACommentOnceThoughTheApiReachesBack5Seconds(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [
            2 => static function (FakeChat $c): void {
                $c->comments[] = FakeChat::comment('b', 1);
                $c->comments[] = FakeChat::comment('c', 2);
            },
            4 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('d', 3),
        ]);
        self::assertSame(['b', 'c', 'd'], self::uuids($this->take($chat, 3)));
    }

    public function testReadsAFullPageOnAtOnce(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [2 => static function (FakeChat $c): void {
            for ($i = 0; $i < ChatWatcher::PAGE_LIMIT + 3; ++$i) {
                $c->comments[] = FakeChat::comment(\sprintf('n%04d', $i), 10 + $i);
            }
        }]);
        $events = $this->take($chat, ChatWatcher::PAGE_LIMIT + 3);
        self::assertCount(ChatWatcher::PAGE_LIMIT + 3, array_unique(self::uuids($events)));
        // One pause after the start, none between the full page and the rest.
        self::assertCount(1, $this->pauses);
    }

    public function testGetsThroughABurstOfCommentsStoredInTheSameSecond(): void
    {
        $burst = 2 * ChatWatcher::PAGE_LIMIT + 200;
        $chat = $this->chat([FakeChat::comment('a', 0)], [
            // A YouTube page of comments, stored one after another within a second.
            2 => static function (FakeChat $c) use ($burst): void {
                for ($i = 0; $i < $burst; ++$i) {
                    $c->comments[] = FakeChat::comment(\sprintf('b%05d', $i), 1, 1, 'youtube');
                }
            },
            6 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('z', 2),
        ]);
        $events = self::uuids($this->take($chat, $burst + 1));
        self::assertCount($burst + 1, array_unique($events));
        self::assertSame('z', $events[$burst]);
    }

    public function testDoesNotSwallowCommentsWhenTheStartFailsHalfway(): void
    {
        $chat = new class extends FakeChat {
            private int $deletionReads = 0;

            public function listDeleted(string $streamId, \DateTimeInterface|string|null $since = null, ?int $limit = null): array
            {
                // The start's first read of deletions fails; meanwhile b comes.
                if (1 === ++$this->deletionReads) {
                    $this->comments[] = FakeChat::comment('b', 1);
                    throw FakeChat::error(503, 'http_error');
                }

                return parent::listDeleted($streamId, $since, $limit);
            }
        };
        $chat->comments = [FakeChat::comment('a', 0)];
        self::assertSame(['b'], self::uuids($this->take($chat, 1)));
    }

    public function testOnAnApiWithoutAfterMissesNoCommentOfAMillisecondThatSpansTwoPages(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [2 => static function (FakeChat $c): void {
            for ($i = 0; $i < ChatWatcher::PAGE_LIMIT - 1; ++$i) {
                $c->comments[] = FakeChat::comment(\sprintf('n%04d', $i), 1);
            }
            // Three in one second (the fake's times are whole seconds): the page ends after the first of them.
            foreach (['t1', 't2', 't3'] as $id) {
                $c->comments[] = FakeChat::comment($id, 2);
            }
        }]);
        $chat->withAfter = false;
        $events = self::uuids($this->take($chat, ChatWatcher::PAGE_LIMIT + 2));
        self::assertCount(ChatWatcher::PAGE_LIMIT + 2, array_unique($events));
        self::assertSame(['t1', 't2', 't3'], \array_slice($events, -3));
    }

    public function testFallsBackToAnEarlierCommentGivenWhenTheCursorCommentIsGone(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0, 0, 'youtube'), FakeChat::comment('b', 1, 1, 'twitch')], [
            2 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('c', 2, 2, 'youtube'),
            // The streamer disconnects Twitch: b and its platform's comments go.
            3 => static fn(FakeChat $c) => $c->comments = array_values(array_filter($c->comments, static fn(array $row): bool => 'twitch' !== self::dig($row, 'platform', 'type'))),
            4 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('d', 3, 3, 'youtube'),
        ]);
        self::assertSame(['c', 'd'], self::uuids($this->take($chat, 2)));
    }

    public function testStartsFromTheNewestAgainWhenNoCommentGivenIsLeft(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0), FakeChat::comment('b', 1)], [
            // a and b went with their platform's connection; c came meanwhile.
            2 => static fn(FakeChat $c) => $c->comments = [FakeChat::comment('c', 5)],
        ]);
        self::assertSame(['c'], self::uuids($this->take($chat, 1)));
        // b, then a as the fallback, then the newest.
        self::assertSame(['b', 'a', null], array_column(\array_slice($chat->reads, 1, 3), 'after'));
    }

    public function testRepeatsNothingOldWhenNoEarlierCommentIsLeftAsACursor(): void
    {
        $chat = $this->chat([FakeChat::comment('old1', -600), FakeChat::comment('old2', -500), FakeChat::comment('x', 0)], [
            2 => static fn(FakeChat $c) => $c->comments = [FakeChat::comment('old1', -600), FakeChat::comment('old2', -500), FakeChat::comment('y', 1)],
        ]);
        self::assertSame(['y'], self::uuids($this->take($chat, 1)));
    }

    public function testGivesADeletionWhoseWriteBecameVisibleLate(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0), FakeChat::comment('b', 1), FakeChat::comment('c', 2)], [
            2 => static fn(FakeChat $c) => $c->deleted[] = ['uuid' => 'b', 'deletedAt' => FakeChat::at(10)],
            // a's deletion, made at 9 s, became visible after b's, at 10 s, was read.
            3 => static fn(FakeChat $c) => $c->deleted[] = ['uuid' => 'a', 'deletedAt' => FakeChat::at(9)],
        ]);
        self::assertSame(['-b', '-a'], self::uuids($this->take($chat, 2)));
    }

    public function testPausesAtLeastASecondAfterAnErrorWhateverTheInterval(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [3 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('b', 1)]);
        $chat->failures = [FakeChat::error(503, 'http_error')];
        $this->take($chat, 1, interval: 0.0);
        self::assertGreaterThanOrEqual(1.0, $this->pauses()[0]);
    }

    public function testStartsReadingByAfterOnceAnEmptyChatGetsItsFirstComment(): void
    {
        $chat = $this->chat([], [
            3 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('a', 0),
            4 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('b', 1),
        ]);
        self::assertSame(['a', 'b'], self::uuids($this->take($chat, 2)));
        self::assertSame('a', $chat->reads[3]['after']);
    }

    public function testOnAnApiWithoutAfterReadsBySinceReaching2MinutesBack(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [
            2 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('b', 60),
            3 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('y', 30, 70, 'youtube'),
        ]);
        $chat->withAfter = false;
        self::assertSame(['b', 'y'], self::uuids($this->take($chat, 2)));
        self::assertSame(FakeChat::at(-120), $chat->reads[1]['since']);
        self::assertSame(FakeChat::at(-60), $chat->reads[2]['since']);
        self::assertSame([null], array_values(array_unique(array_column($chat->reads, 'after'))));
    }

    public function testMovesOnToAfterWhenTheApiGetsItMidWatch(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [
            2 => static function (FakeChat $c): void {
                $c->withAfter = true;
                $c->comments[] = FakeChat::comment('b', 1);
            },
            3 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('c', 2),
        ]);
        $chat->withAfter = false;
        self::assertSame(['b', 'c'], self::uuids($this->take($chat, 2)));
        self::assertSame('b', $chat->reads[2]['after']);
    }

    public function testGivesTheDeletionsAfterTheStartOnce(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0), FakeChat::comment('b', 1)], [
            2 => static fn(FakeChat $c) => $c->deleted[] = ['uuid' => 'a', 'deletedAt' => FakeChat::at(5)],
            3 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('c', 6),
        ]);
        $chat->deleted = [['uuid' => 'old', 'deletedAt' => FakeChat::at(-50)]];
        $events = $this->take($chat, 2);
        self::assertSame([ChatEvent::DELETED, ChatEvent::COMMENT], array_map(static fn(ChatEvent $e): string => $e->type, $events));
        self::assertSame('a', $events[0]->uuid);
        self::assertSame(FakeChat::at(5), Transport::isoTime($events[0]->deletedAt ?? new \DateTimeImmutable()));

        $chat = $this->chat([FakeChat::comment('a', 0)], [2 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('b', 2)]);
        $chat->deleted = [['uuid' => 'a', 'deletedAt' => FakeChat::at(1)]];
        self::assertSame(['b'], self::uuids($this->take($chat, 1, deletions: false)));
    }

    public function testRidesOutServerErrorsAndTheRequestLimitTellingOnError(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)], [
            // Reads 1 and 2 fail, read 3 is the start, read 4 finds b.
            2 => static fn(FakeChat $c) => $c->failures[] = FakeChat::error(429, 'rate_limited'),
            4 => static fn(FakeChat $c) => $c->comments[] = FakeChat::comment('b', 1),
        ]);
        $chat->failures = [FakeChat::error(503, 'http_error')];
        $seen = [];
        self::assertSame(['b'], self::uuids($this->take($chat, 1, onError: static function (\Throwable $error) use (&$seen): void {
            $seen[] = $error::class;
        })));
        self::assertSame([ServerException::class, RateLimitException::class], $seen);
        // The pause after errors in a row doubles from the interval.
        self::assertSame([10.0, 20.0], \array_slice($this->pauses, 0, 2));
    }

    public function testEndsOnAnErrorItCannotRideOut(): void
    {
        $chat = $this->chat([]);
        $chat->failures = [FakeChat::error(403, 'plan_limit')];
        $this->expectException(PermissionException::class);
        $this->take($chat, 1);
    }

    public function testStopsWhenStopSaysSo(): void
    {
        $chat = $this->chat([FakeChat::comment('a', 0)]);
        $watcher = new ChatWatcher($chat, self::STREAM, 5.0, null, true, 100, true, $this->pause(...), null, static fn(): bool => true);
        self::assertSame(['a'], self::uuids(iterator_to_array($watcher->run(), false)));
    }

    /**
     * @param list<array<string, mixed>>         $comments
     * @param array<int, \Closure(FakeChat): mixed> $steps    run before the read of that number
     */
    private function chat(array $comments, array $steps = []): FakeChat
    {
        $chat = new FakeChat();
        $chat->comments = $comments;
        $chat->beforeRead = static function (int $read) use ($chat, $steps): void {
            if (isset($steps[$read])) {
                $steps[$read]($chat);
            }
        };

        return $chat;
    }

    private function pause(float $seconds): void
    {
        $this->pauses[] = $seconds;
        if (\count($this->pauses) > 200) {
            throw new \LogicException('The watch keeps waiting: the events it was to give never came');
        }
    }

    /**
     * The pauses the watcher asked for, read through a method: PHPStan otherwise
     * keeps take()'s reset of the property and doesn't see the pause callback fill it.
     *
     * @return list<float>
     */
    private function pauses(): array
    {
        return $this->pauses;
    }

    /**
     * The first `$count` events of a watch.
     *
     * @return list<ChatEvent>
     */
    private function take(FakeChat $chat, int $count, bool $includeHistory = false, bool $deletions = true, ?\Closure $onError = null, float $interval = 5.0): array
    {
        $this->pauses = [];
        $watcher = new ChatWatcher($chat, self::STREAM, $interval, null, $includeHistory, 100, $deletions, $this->pause(...), $onError, null);
        $events = [];
        foreach ($watcher->run() as $event) {
            $events[] = $event;
            if (\count($events) === $count) {
                break;
            }
        }

        return $events;
    }

    /**
     * @param list<ChatEvent> $events
     *
     * @return list<string>
     */
    private static function uuids(array $events): array
    {
        return array_map(static fn(ChatEvent $event): string => ChatEvent::DELETED === $event->type ? '-' . $event->uuid : $event->uuid, $events);
    }
}
