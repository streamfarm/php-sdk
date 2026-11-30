<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Unit;

use StreamFarm\Exception\WaitTimeoutException;
use StreamFarm\StreamFarm;

final class ResourcesTest extends TestCase
{
    private const S = '7f3c9a1e-2b4d-4e6f-8a0b-1c2d3e4f5a6b';

    public function testAllReadsUntilTheLastPageAndGivesAnItemMetTwiceOnce(): void
    {
        // A stream made while reading pushes b onto page 2 as well.
        $http = new FakeHttp(self::page(['a', 'b'], 1, 3), self::page(['b', 'c'], 2, 3), self::page(['d'], 3, 3));
        $seen = [];
        foreach ($this->client($http)->streams->all(size: 2, search: 'x') as $stream) {
            $seen[] = $stream->uuid;
        }
        self::assertSame(['a', 'b', 'c', 'd'], $seen);
        self::assertSame(
            ['page=1&size=2&search=x', 'page=2&size=2&search=x', 'page=3&size=2&search=x'],
            array_map(static fn($r): string => $r->getUri()->getQuery(), $http->requests),
        );
    }

    public function testAllStopsAtAnEmptyPageAndReadsNothingMoreOnceYouBreakOut(): void
    {
        $empty = new FakeHttp(FakeHttp::json(['items' => [], 'pagination' => ['page' => 1, 'size' => 20, 'total' => 0, 'pages' => 0]]));
        self::assertSame([], iterator_to_array($this->client($empty)->broadcasts->all()));
        self::assertCount(1, $empty->requests);

        $http = new FakeHttp(self::page(['a', 'b'], 1, 5));
        foreach ($this->client($http)->streams->all() as $stream) {
            break;
        }
        self::assertCount(1, $http->requests);
    }

    public function testAPageIsItsItems(): void
    {
        $page = $this->client(new FakeHttp(self::page(['a', 'b'], 1, 2)))->streams->list();
        self::assertCount(2, $page);
        self::assertTrue($page->hasMore());
        self::assertSame(['a', 'b'], array_map(static fn($stream): string => $stream->uuid, iterator_to_array($page)));
    }

    public function testWaitUntilLiveReturnsTheStreamOnceItIsLive(): void
    {
        $http = new FakeHttp(self::stream(false), self::stream(true));
        $stream = $this->client($http)->streams->waitUntilLive(self::S, interval: 2.0);
        self::assertTrue($stream->live);
        self::assertSame([2.0], $this->slept);
    }

    public function testWaitUntilLiveGivesUpInTime(): void
    {
        $this->expectException(WaitTimeoutException::class);
        $this->client(new FakeHttp(self::stream(false)))->streams->waitUntilLive(self::S, timeout: 0.0);
    }

    public function testTheVersionIsTheChangelogsLatest(): void
    {
        $changelog = (string) file_get_contents(__DIR__ . '/../../CHANGELOG.md');
        self::assertMatchesRegularExpression('/^## ' . preg_quote(StreamFarm::VERSION, '/') . '\b/m', $changelog);
        preg_match_all('/^## (\d+\.\d+\.\d+)/m', $changelog, $versions);
        self::assertSame(StreamFarm::VERSION, $versions[1][0] ?? null);
    }

    /**
     * @param list<string> $uuids
     */
    private static function page(array $uuids, int $page, int $pages): \Psr\Http\Message\ResponseInterface
    {
        $items = array_map(static fn(string $uuid): array => ['uuid' => $uuid] + TransportTest::stream(), $uuids);

        return FakeHttp::json(['items' => $items, 'pagination' => ['page' => $page, 'size' => 2, 'total' => $pages * 2, 'pages' => $pages]]);
    }

    private static function stream(bool $live): \Psr\Http\Message\ResponseInterface
    {
        return FakeHttp::json(['item' => ['live' => $live] + TransportTest::stream()]);
    }
}
