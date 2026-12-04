<?php

declare(strict_types=1);

namespace StreamFarm;

use Http\Discovery\Psr17FactoryDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use StreamFarm\Exception\InvalidArgumentException;
use StreamFarm\Http\HttpClientFactory;
use StreamFarm\Http\ResponseInfo;
use StreamFarm\Http\Transport;
use StreamFarm\Model\ApiKeyInfo;
use StreamFarm\Resource\Account;
use StreamFarm\Resource\Ads;
use StreamFarm\Resource\Broadcasts;
use StreamFarm\Resource\Comments;
use StreamFarm\Resource\Connections;
use StreamFarm\Resource\Overlay;
use StreamFarm\Resource\Platforms;
use StreamFarm\Resource\Regions;
use StreamFarm\Resource\Stats;
use StreamFarm\Resource\Streams;
use StreamFarm\Resource\Studio;

/**
 * The StreamFarm public API client.
 *
 * ```php
 * $sf = new StreamFarm\StreamFarm(); // the key from STREAMFARM_API_KEY
 * foreach ($sf->streams->all() as $stream) { echo $stream->name, "\n"; }
 * ```
 *
 * @phpstan-type Options array{
 *     baseUrl?: string,
 *     timeout?: float|int,
 *     maxRetries?: int,
 *     httpClient?: ClientInterface,
 *     requestFactory?: RequestFactoryInterface,
 *     streamFactory?: StreamFactoryInterface,
 *     userAgent?: string,
 *     onResponse?: callable(ResponseInfo): void,
 *     sleep?: callable(float): void,
 * }
 */
final class StreamFarm
{
    public const VERSION = '1.5.0';
    public const DEFAULT_BASE_URL = 'https://api.streamfarm.ru/api/public/v1';
    public const DEFAULT_TIMEOUT = 30.0;
    public const DEFAULT_MAX_RETRIES = 2;

    private const OPTIONS = ['baseUrl', 'timeout', 'maxRetries', 'httpClient', 'requestFactory', 'streamFactory', 'userAgent', 'onResponse', 'sleep'];

    public readonly Streams $streams;
    public readonly Platforms $platforms;
    public readonly Ads $ads;
    public readonly Overlay $overlay;
    public readonly Comments $comments;
    public readonly Studio $studio;
    public readonly Regions $regions;
    public readonly Connections $connections;
    public readonly Stats $stats;
    public readonly Broadcasts $broadcasts;
    public readonly Account $account;

    private readonly Transport $transport;

    /**
     * @param string|null $apiKey  the API key, `sf_…`; by default STREAMFARM_API_KEY from the environment
     * @param Options     $options
     *                             - baseUrl: by default https://api.streamfarm.ru/api/public/v1; a local stack: http://localhost:3001/api/public/v1
     *                             - timeout: seconds a request may take, for the HTTP client the SDK makes (Guzzle or Symfony); 30 by default, 0 for none
     *                             - maxRetries: how many times a failed request is retried (README, «Повторы»); 2 by default
     *                             - httpClient: a PSR-18 client of your own (set its timeout yourself)
     *                             - requestFactory, streamFactory: PSR-17 factories; found by php-http/discovery by default
     *                             - userAgent: added to the User-Agent, e.g. `my-bot/1.2`
     *                             - onResponse: called with a ResponseInfo on every answer, retries included
     *                             - sleep: how the SDK waits between retries and chat reads, seconds (for tests)
     */
    public function __construct(#[\SensitiveParameter] ?string $apiKey = null, array $options = [])
    {
        $unknown = array_diff(array_keys($options), self::OPTIONS);
        if ([] !== $unknown) {
            throw new InvalidArgumentException(\sprintf('Unknown option: %s (known: %s)', implode(', ', $unknown), implode(', ', self::OPTIONS)));
        }

        $apiKey ??= self::envApiKey();
        if (null === $apiKey || '' === $apiKey) {
            throw new InvalidArgumentException('No API key: pass it or set STREAMFARM_API_KEY');
        }
        // Printable ASCII only: anything else can't go into a header.
        // \z, not $: PCRE's $ also matches before a final newline.
        if (!preg_match('/^[\x21-\x7e]+\z/', $apiKey)) {
            throw new InvalidArgumentException('The API key must be printable ASCII without spaces: sf_…');
        }
        if (isset($options['userAgent']) && !preg_match('/^[\x20-\x7e]*\z/', $options['userAgent'])) {
            throw new InvalidArgumentException('userAgent must be printable ASCII');
        }

        $baseUrl = rtrim($options['baseUrl'] ?? self::DEFAULT_BASE_URL, '/');
        if (false === filter_var($baseUrl, \FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $baseUrl)) {
            throw new InvalidArgumentException(\sprintf("baseUrl isn't a URL: %s", $baseUrl));
        }
        $timeout = (float) ($options['timeout'] ?? self::DEFAULT_TIMEOUT);
        $maxRetries = $options['maxRetries'] ?? self::DEFAULT_MAX_RETRIES;
        if ($timeout < 0 || $maxRetries < 0) {
            throw new InvalidArgumentException('timeout and maxRetries must be ≥ 0');
        }
        $sleep = $options['sleep'] ?? static function (float $seconds): void {
            if ($seconds > 0) {
                usleep((int) round($seconds * 1_000_000));
            }
        };

        $this->transport = new Transport(
            $apiKey,
            $baseUrl,
            $options['httpClient'] ?? HttpClientFactory::create($timeout),
            $options['requestFactory'] ?? Psr17FactoryDiscovery::findRequestFactory(),
            $options['streamFactory'] ?? Psr17FactoryDiscovery::findStreamFactory(),
            $maxRetries,
            trim(\sprintf('streamfarm-php/%s php/%s %s', self::VERSION, \PHP_VERSION, $options['userAgent'] ?? '')),
            $options['onResponse'] ?? null,
            $sleep,
        );
        $this->streams = new Streams($this->transport, $sleep);
        $this->platforms = new Platforms($this->transport);
        $this->ads = new Ads($this->transport);
        $this->overlay = new Overlay($this->transport);
        $this->comments = new Comments($this->transport, $sleep);
        $this->studio = new Studio($this->transport);
        $this->regions = new Regions($this->transport);
        $this->connections = new Connections($this->transport);
        $this->stats = new Stats($this->transport);
        $this->broadcasts = new Broadcasts($this->transport);
        $this->account = new Account($this->transport);
    }

    /** The API's base URL the client works with. */
    public function baseUrl(): string
    {
        return $this->transport->baseUrl;
    }

    /** The key the client works with: its name, scopes, streams and expiry. Any key may read it. */
    public function keyInfo(): ApiKeyInfo
    {
        $answer = $this->transport->request('GET', '/') ?? [];
        if (!\is_array($answer['key'] ?? null)) {
            throw new Exception\UnexpectedResponseException('The answer has no key (GET /)');
        }

        /** @var array<string, mixed> $key */
        $key = $answer['key'];

        return new ApiKeyInfo($key);
    }

    /**
     * Any request to the API, for what this version of the SDK doesn't know
     * yet: the answer's JSON as arrays (null for 204), with the SDK's key,
     * retries and errors.
     *
     * @param string                    $path  under the base URL: `/streams/<id>/…`
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $body
     *
     * @return array<mixed>|null
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null): ?array
    {
        return $this->transport->request(strtoupper($method), '/' . ltrim($path, '/'), $query, $body);
    }

    private static function envApiKey(): ?string
    {
        $value = getenv('STREAMFARM_API_KEY');
        if (\is_string($value) && '' !== $value) {
            return $value;
        }
        $value = $_ENV['STREAMFARM_API_KEY'] ?? $_SERVER['STREAMFARM_API_KEY'] ?? null;

        return \is_string($value) && '' !== $value ? $value : null;
    }
}
