<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

/** 429: over the key's request limit; getRetryAfter() says when to try again. */
class RateLimitException extends ApiException {}
