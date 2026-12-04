<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Exception\WaitTimeoutException;
use StreamFarm\Model\Credentials;
use StreamFarm\Model\Page;
use StreamFarm\Model\Stream;

/**
 * The account's streams.
 *
 * @phpstan-type StreamCreate array{name: string, regionUuid: string, category?: string, description?: string, enableComments?: bool, madeForKids?: bool, hasPaidPromotion?: bool}
 * @phpstan-type StreamUpdate array{name?: string, category?: string, enableComments?: bool, madeForKids?: bool, hasPaidPromotion?: bool, transcodeRequested?: bool}
 */
final class Streams extends Resource
{
    /** @var \Closure(float): void */
    private readonly \Closure $sleep;

    /**
     * @param callable(float): void $sleep
     */
    public function __construct(\StreamFarm\Http\Transport $transport, callable $sleep)
    {
        parent::__construct($transport);
        $this->sleep = $sleep(...);
    }

    /**
     * A page of the streams the key reaches, newest first (`streams:read`).
     *
     * @param int|null    $page   from 1
     * @param int|null    $size   up to 100; 20 by default
     * @param string|null $search by name
     *
     * @return Page<Stream>
     */
    public function list(?int $page = null, ?int $size = null, ?string $search = null): Page
    {
        return $this->page(Stream::class, '/streams', ['page' => $page, 'size' => $size, 'search' => $search]);
    }

    /**
     * Every stream the key reaches, page after page: `foreach ($sf->streams->all() as $stream)` (`streams:read`).
     *
     * @return \Generator<int, Stream>
     */
    public function all(?int $size = null, ?string $search = null): \Generator
    {
        return self::paginate(fn(int $page): Page => $this->list($page, $size, $search));
    }

    /**
     * Makes a stream (`streams:write`; not with a key limited to some streams).
     *
     * @param StreamCreate $params `name` and `regionUuid` (from `$sf->regions->list()`) are required
     */
    public function create(array $params): Stream
    {
        return $this->item(Stream::class, 'POST', '/streams', body: $params);
    }

    /** The stream: settings, whether it is live, its limits and figures (`streams:read`). */
    public function get(string $streamId): Stream
    {
        return $this->item(Stream::class, 'GET', '/streams/' . self::segment($streamId, 'streamId'));
    }

    /**
     * Changes the given fields only (`streams:write`). The region doesn't change.
     *
     * @param StreamUpdate $params
     */
    public function update(string $streamId, array $params): Stream
    {
        return $this->item(Stream::class, 'PATCH', '/streams/' . self::segment($streamId, 'streamId'), body: $params);
    }

    /** Deletes the stream, stopping its broadcast (`streams:write`). */
    public function delete(string $streamId): void
    {
        $this->transport->request('DELETE', '/streams/' . self::segment($streamId, 'streamId'));
    }

    /** Makes a stream frozen past the tariff's the active one (`streams:write`). */
    public function activate(string $streamId): Stream
    {
        return $this->item(Stream::class, 'POST', '/streams/' . self::segment($streamId, 'streamId') . '/activate');
    }

    /**
     * What an encoder publishes with: the RTMP server and key, and WHIP's
     * address and token (`streams:credentials`). With them one broadcasts as
     * the owner: keep them secret.
     */
    public function credentials(string $streamId): Credentials
    {
        return $this->item(Credentials::class, 'GET', '/streams/' . self::segment($streamId, 'streamId') . '/credentials');
    }

    /**
     * «Сменить ключ»: a new key for a stream whose key got out, returned as
     * credentials() gives it (`streams:credentials` and `streams:write`). The
     * old key stops working at once and a broadcast on air with it stops; the
     * server, WHIP address and player stay the same.
     */
    public function regenerateCredentials(string $streamId): Credentials
    {
        return $this->item(Credentials::class, 'POST', '/streams/' . self::segment($streamId, 'streamId') . '/credentials/regenerate');
    }

    /**
     * Waits until the encoder publishes to the stream (`live`) and returns
     * it (`streams:read`).
     *
     * @param float $timeout  seconds to wait; 5 minutes by default
     * @param float $interval seconds between looks
     *
     * @throws WaitTimeoutException it isn't live in time
     */
    public function waitUntilLive(string $streamId, float $timeout = 300.0, float $interval = 5.0): Stream
    {
        $deadline = hrtime(true) + (int) ($timeout * 1e9);
        for (;;) {
            $stream = $this->get($streamId);
            if ($stream->live) {
                return $stream;
            }
            $left = ($deadline - hrtime(true)) / 1e9;
            if ($left <= 0) {
                throw new WaitTimeoutException(\sprintf("The stream didn't go live within %s s", $timeout));
            }
            ($this->sleep)(min($interval, $left));
        }
    }
}
