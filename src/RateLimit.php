<?php

declare(strict_types=1);

namespace StreamFarm;

/** The key's request limit, from the answer's X-RateLimit-* headers. */
final class RateLimit
{
    public function __construct(
        /** Requests a minute the key may make. */
        public readonly int $limit,
        /** Requests left in this minute. */
        public readonly int $remaining,
        /** Seconds until the minute starts over. */
        public readonly int $resetSec,
    ) {}
}
