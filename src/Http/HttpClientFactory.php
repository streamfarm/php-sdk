<?php

declare(strict_types=1);

namespace StreamFarm\Http;

use GuzzleHttp\Client as GuzzleClient;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\Psr18Client;

/**
 * The HTTP client the SDK makes when it is given none. PSR-18 has no
 * timeout, so the clients the SDK knows get one here; any other is found by
 * php-http/discovery as it is: give it a timeout yourself.
 *
 * @internal
 */
final class HttpClientFactory
{
    /**
     * @param float $timeout seconds a request may take; 0 for none
     */
    public static function create(float $timeout): ClientInterface
    {
        // Guzzle 7 and later: Guzzle 6 isn't a PSR-18 client.
        /** @phpstan-ignore function.alreadyNarrowedType (true with the Guzzle 7 of the tests; a project may have Guzzle 6) */
        if (class_exists(GuzzleClient::class) && is_a(GuzzleClient::class, ClientInterface::class, true)) {
            return new GuzzleClient([
                'timeout' => $timeout,
                'connect_timeout' => $timeout > 0 ? min($timeout, 10.0) : 0,
                'http_errors' => false,
            ]);
        }
        if (class_exists(Psr18Client::class) && class_exists(HttpClient::class)) {
            try {
                return new Psr18Client(HttpClient::create($timeout > 0 ? ['timeout' => $timeout, 'max_duration' => $timeout] : []));
            } catch (\Throwable) {
                // Symfony before 5.1 has no max_duration.
                return new Psr18Client(HttpClient::create($timeout > 0 ? ['timeout' => $timeout] : []));
            }
        }

        return Psr18ClientDiscovery::find();
    }
}
