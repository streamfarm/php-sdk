<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Broadcast;
use StreamFarm\Model\Page;

/** The broadcast history, newest first (`streams:read`). */
final class Broadcasts extends Resource
{
    /**
     * @param string|null                    $streamUuid only this stream's
     * @param \DateTimeInterface|string|null $from       only those started from then on
     * @param \DateTimeInterface|string|null $to         only those started before then
     *
     * @return Page<Broadcast>
     */
    public function list(?int $page = null, ?int $size = null, ?string $streamUuid = null, \DateTimeInterface|string|null $from = null, \DateTimeInterface|string|null $to = null): Page
    {
        return $this->page(Broadcast::class, '/broadcasts', ['page' => $page, 'size' => $size, 'streamUuid' => $streamUuid, 'from' => $from, 'to' => $to]);
    }

    /**
     * Every broadcast that fits, page after page.
     *
     * @return \Generator<int, Broadcast>
     */
    public function all(?int $size = null, ?string $streamUuid = null, \DateTimeInterface|string|null $from = null, \DateTimeInterface|string|null $to = null): \Generator
    {
        return self::paginate(fn(int $page): \StreamFarm\Model\Page => $this->list($page, $size, $streamUuid, $from, $to));
    }
}
