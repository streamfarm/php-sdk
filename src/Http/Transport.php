<?php

declare(strict_types=1);

namespace StreamFarm\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use StreamFarm\Exception\ApiException;
use StreamFarm\Exception\ConnectionException;
use StreamFarm\Exception\InvalidArgumentException;
use StreamFarm\Exception\RateLimitException;
use StreamFarm\Exception\ServerException;
use StreamFarm\Exception\TimeoutException;
use StreamFarm\Exception\UnexpectedResponseException;
use StreamFarm\RateLimit;

/**
 * The client's transport: one HTTP request per try, retries and errors.
 *
 * @internal
 */
final class Transport
{
    /** A 429 asking to wait longer than this is thrown at once instead of waited out. */
    public const MAX_RETRY_AFTER_SEC = 60;

    // Methods whose request may be repeated after a failure without doing
    // twice what it does: a POST or PATCH that failed on the server may have
    // shown the ad or banned the author already.
    private const IDEMPOTENT = ['GET', 'PUT', 'DELETE'];
    // 502s worth another try: something didn't answer. Not the platforms'
    // refusals and quotas: another try gets the same answer.
    private const RETRYABLE_502 = ['core_unavailable', 'platform_unavailable', 'studio_server_unavailable', 'http_error'];

    /** @var \Closure(float): void */
    private readonly \Closure $sleep;

    /** @var (\Closure(ResponseInfo): void)|null */
    private readonly ?\Closure $onResponse;

    /**
     * @param callable(float): void               $sleep      waits that many seconds
     * @param (callable(ResponseInfo): void)|null $onResponse
     */
    public function __construct(
        #[\SensitiveParameter]
        private readonly string $apiKey,
        public readonly string $baseUrl,
        private readonly ClientInterface $http,
        private readonly RequestFactoryInterface $requests,
        private readonly StreamFactoryInterface $streams,
        private readonly int $maxRetries,
        private readonly string $userAgent,
        ?callable $onResponse,
        callable $sleep,
    ) {
        $this->onResponse = null === $onResponse ? null : $onResponse(...);
        $this->sleep = $sleep(...);
    }

    /**
     * What var_dump, print_r and debuggers show: the key masked.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return ['apiKey' => 'sf_…', 'baseUrl' => $this->baseUrl, 'maxRetries' => $this->maxRetries, 'userAgent' => $this->userAgent];
    }

    /**
     * The answer's JSON, decoded as arrays; null for 204.
     *
     * @param string                             $path  under the base URL, starting with `/`; ids already encoded
     * @param array<string, mixed>               $query null leaves a parameter out
     * @param array<string, mixed>|null          $body  sent as JSON; null: no body
     *
     * @return array<mixed>|null
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null, ?int $maxRetries = null): ?array
    {
        $maxRetries ??= $this->maxRetries;
        for ($attempt = 0; ; ++$attempt) {
            try {
                return $this->once($method, $path, $query, $body, $attempt);
            } catch (ApiException|ConnectionException $error) {
                $wait = $attempt < $maxRetries ? self::retryDelay($error, $method, $attempt) : null;
                if (null === $wait) {
                    throw $error;
                }
                ($this->sleep)($wait);
            }
        }
    }

    /**
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $body
     *
     * @return array<mixed>|null
     */
    private function once(string $method, string $path, array $query, ?array $body, int $attempt): ?array
    {
        $request = $this->requests->createRequest($method, $this->baseUrl . $path . self::queryString($query))
            ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', $this->userAgent);
        if (null !== $body) {
            // An empty body is still an object: `{}`, not `[]`.
            try {
                $json = json_encode([] === $body ? new \stdClass() : $body, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
            } catch (\JsonException $error) {
                // A string cut in the middle of a letter (substr on UTF-8), say.
                throw new InvalidArgumentException(\sprintf("The request body can't be JSON: %s (%s %s)", $error->getMessage(), $method, $path), 0, $error);
            }
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streams->createStream($json));
        }

        $started = hrtime(true);
        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface $error) {
            $message = \sprintf('The request failed: %s (%s %s)', $error->getMessage(), $method, $path);
            throw self::connectionError($error::class, $error->getMessage(), $message);
        }

        $status = $response->getStatusCode();
        $correlationId = $response->getHeaderLine('X-Correlation-Id') ?: null;
        $rateLimit = self::rateLimit($response);
        $text = $this->readBody($response, $method, $path);
        $this->report(new ResponseInfo($method, $path, $status, $attempt, (hrtime(true) - $started) / 1e6, $correlationId, $rateLimit));

        if ($status >= 400) {
            throw self::error($response, $text, $method, $path, $correlationId, $rateLimit);
        }
        if (204 === $status || '' === $text) {
            return null;
        }
        try {
            $data = json_decode($text, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new UnexpectedResponseException(\sprintf('The answer is not JSON (%s %s)', $method, $path), 0, $error);
        }
        if (!\is_array($data)) {
            throw new UnexpectedResponseException(\sprintf('The answer is not a JSON object (%s %s)', $method, $path));
        }

        return $data;
    }

    /**
     * The answer's body. A client that streams it (Symfony's) fails while
     * reading it when the connection drops or the time runs out: by an
     * exception, or by a warning and a body cut short. Either is no answer.
     */
    private function readBody(ResponseInterface $response, string $method, string $path): string
    {
        $warning = null;
        set_error_handler(static function (int $level, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        }, \E_WARNING | \E_USER_WARNING);
        try {
            $text = (string) $response->getBody();
        } catch (\Throwable $error) {
            throw self::connectionError($error::class, $error->getMessage(), \sprintf('The answer broke off: %s (%s %s)', $error->getMessage(), $method, $path));
        } finally {
            restore_error_handler();
        }
        if (null !== $warning) {
            throw self::connectionError('E_WARNING', $warning, \sprintf('The answer broke off: %s (%s %s)', $warning, $method, $path));
        }

        return $text;
    }

    /**
     * No answer, from the client's exception by its class and message only:
     * Guzzle's and Symfony's keep the request, and with it the Authorization
     * header, which error reporters and print_r would show — also from a
     * stack trace's arguments, so this takes strings, not the exception.
     */
    private static function connectionError(string $class, string $reason, string $message): ConnectionException
    {
        $previous = new \RuntimeException($class . ': ' . $reason);
        // cURL's 28 and the clients' own words for a timeout.
        if (preg_match('/timed? ?out|timeout|cURL error 28|max duration/i', $reason)) {
            return new TimeoutException($message, 0, $previous);
        }

        return new ConnectionException($message, 0, $previous);
    }

    private function report(ResponseInfo $info): void
    {
        if (null === $this->onResponse) {
            return;
        }
        try {
            ($this->onResponse)($info);
        } catch (\Throwable) {
            // A logging hook must not break the request.
        }
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function queryString(array $query): string
    {
        $params = [];
        foreach ($query as $name => $value) {
            if (null === $value) {
                continue;
            }
            if (\is_array($value)) {
                if ([] === $value) {
                    continue;
                }
                $params[$name] = implode(',', array_map(static fn(mixed $item): string => self::queryValue($name, $item), $value));
            } else {
                $params[$name] = self::queryValue($name, $value);
            }
        }

        return [] === $params ? '' : '?' . http_build_query($params, '', '&', \PHP_QUERY_RFC3986);
    }

    private static function queryValue(string $name, mixed $value): string
    {
        return match (true) {
            $value instanceof \DateTimeInterface => self::isoTime($value),
            \is_bool($value) => $value ? 'true' : 'false',
            \is_string($value), \is_int($value), \is_float($value) => (string) $value,
            default => throw new InvalidArgumentException(\sprintf('The query parameter %s is %s', $name, get_debug_type($value))),
        };
    }

    /** A time as the API writes it: ISO 8601 in UTC with milliseconds. */
    public static function isoTime(\DateTimeInterface $time): string
    {
        return \DateTimeImmutable::createFromInterface($time)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
    }

    private static function rateLimit(ResponseInterface $response): ?RateLimit
    {
        $limit = $response->getHeaderLine('X-RateLimit-Limit');
        if ('' === $limit) {
            return null;
        }

        return new RateLimit(
            (int) $limit,
            (int) $response->getHeaderLine('X-RateLimit-Remaining'),
            (int) $response->getHeaderLine('X-RateLimit-Reset'),
        );
    }

    /** Seconds from Retry-After: a number of seconds or an HTTP date. */
    private static function retryAfter(ResponseInterface $response): ?int
    {
        $value = trim($response->getHeaderLine('Retry-After'));
        if ('' === $value) {
            return null;
        }
        if (is_numeric($value)) {
            return max(0, (int) ceil((float) $value));
        }
        $time = strtotime($value);

        return false === $time ? null : max(0, $time - time());
    }

    private static function error(ResponseInterface $response, string $text, string $method, string $path, ?string $correlationId, ?RateLimit $rateLimit): ApiException
    {
        $status = $response->getStatusCode();
        $code = 'http_error';
        $message = trim(\sprintf('HTTP %d %s', $status, $response->getReasonPhrase()));
        $details = null;
        try {
            $data = json_decode($text, true, 512, \JSON_THROW_ON_ERROR);
            if (\is_array($data) && \is_array($data['error'] ?? null) && \is_string($data['error']['code'] ?? null)) {
                $code = $data['error']['code'];
                if (\is_string($data['error']['message'] ?? null)) {
                    $message = $data['error']['message'];
                }
                $details = $data['error']['details'] ?? null;
            }
        } catch (\JsonException) {
            // Not the API's JSON: a proxy's page. The status says enough.
        }

        return ApiException::fromAnswer($status, $code, $message, $details, $method, $path, $correlationId, $rateLimit, self::retryAfter($response));
    }

    /** Seconds to wait before retrying after `$error`; null: don't retry. */
    private static function retryDelay(ApiException|ConnectionException $error, string $method, int $attempt): ?float
    {
        // Over the limit, the API refused before doing anything: any method may go again.
        if ($error instanceof RateLimitException) {
            $seconds = $error->getRetryAfter() ?? 1;
            if ($seconds > self::MAX_RETRY_AFTER_SEC) {
                return null;
            }

            return $seconds + mt_rand(0, 250) / 1000;
        }
        if (!\in_array($method, self::IDEMPOTENT, true)) {
            return null;
        }
        $retryable = $error instanceof ConnectionException
            || ($error instanceof ServerException && (
                503 === $error->getStatus()
                || 504 === $error->getStatus()
                || (502 === $error->getStatus() && \in_array($error->getErrorCode(), self::RETRYABLE_502, true))
            ));
        if (!$retryable) {
            return null;
        }
        $base = min(8.0, 0.5 * 2 ** $attempt);

        return $base * (0.75 + mt_rand(0, 500) / 1000);
    }
}
