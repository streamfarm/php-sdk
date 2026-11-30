<?php

declare(strict_types=1);

namespace StreamFarm\Http;

use StreamFarm\RateLimit;

/** What every request reports when its answer comes (the `onResponse` option): for logs and metrics. */
final class ResponseInfo
{
    public function __construct(
        public readonly string $method,
        /** The path under the base URL, without the query. */
        public readonly string $path,
        public readonly int $status,
        /** 0 for the first try, 1 for the first retry, … */
        public readonly int $attempt,
        public readonly float $durationMs,
        public readonly ?string $correlationId,
        public readonly ?RateLimit $rateLimit,
    ) {}
}
