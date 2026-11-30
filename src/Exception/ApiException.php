<?php

declare(strict_types=1);

namespace StreamFarm\Exception;

use StreamFarm\RateLimit;

/**
 * The API answered with an error: `{ error: { code, message, details? } }`.
 * The class follows the HTTP status; getErrorCode() says exactly why
 * (StreamFarm\ErrorCode). getCode() is the HTTP status.
 */
class ApiException extends \RuntimeException implements StreamFarmException
{
    /**
     * @param string     $errorCode  `plan_limit`, `insufficient_scope`, … (`http_error`: an answer that isn't the API's JSON)
     * @param mixed      $details    more about it, by code: `required` for `insufficient_scope`, `limit`, `max`, `current` for `plan_limit`, …
     * @param int|null   $retryAfter seconds from Retry-After
     */
    final public function __construct(
        private readonly int $status,
        private readonly string $errorCode,
        private readonly string $apiMessage,
        private readonly mixed $details,
        private readonly string $method,
        private readonly string $path,
        private readonly ?string $correlationId,
        private readonly ?RateLimit $rateLimit,
        private readonly ?int $retryAfter = null,
    ) {
        parent::__construct(\sprintf('%d %s: %s (%s %s)', $status, $errorCode, $apiMessage, $method, $path), $status);
    }

    /**
     * The exception class for the answer's HTTP status.
     */
    public static function fromAnswer(
        int $status,
        string $errorCode,
        string $apiMessage,
        mixed $details,
        string $method,
        string $path,
        ?string $correlationId,
        ?RateLimit $rateLimit,
        ?int $retryAfter = null,
    ): self {
        $class = match (true) {
            401 === $status => AuthenticationException::class,
            403 === $status => PermissionException::class,
            404 === $status => NotFoundException::class,
            409 === $status => ConflictException::class,
            400 === $status, 422 === $status => ValidationException::class,
            429 === $status => RateLimitException::class,
            $status >= 500 => ServerException::class,
            default => self::class,
        };

        return new $class($status, $errorCode, $apiMessage, $details, $method, $path, $correlationId, $rateLimit, $retryAfter);
    }

    /** The HTTP status. */
    public function getStatus(): int
    {
        return $this->status;
    }

    /** Why: `plan_limit`, `insufficient_scope`, … (StreamFarm\ErrorCode). */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /** The API's message, in English. */
    public function getApiMessage(): string
    {
        return $this->apiMessage;
    }

    /** More about it, by code (decoded JSON: arrays). */
    public function getDetails(): mixed
    {
        return $this->details;
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    /** The path under the API's base URL. */
    public function getPath(): string
    {
        return $this->path;
    }

    /** X-Correlation-Id of the answer: name it when you write to support. */
    public function getCorrelationId(): ?string
    {
        return $this->correlationId;
    }

    public function getRateLimit(): ?RateLimit
    {
        return $this->rateLimit;
    }

    /** Seconds to wait before trying again, from Retry-After. */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
