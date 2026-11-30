<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Unit;

use Nyholm\Psr7\Factory\Psr17Factory;
use StreamFarm\StreamFarm;

abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    public const API_KEY = 'sf_TESTKEY00001_abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQ';
    public const BASE_URL = 'https://api.test/api/public/v1';

    /** @var list<float> the waits the client asked for, seconds */
    protected array $slept = [];

    /**
     * A client over the fake HTTP client; its waits are recorded, not slept.
     *
     * @param array<string, mixed> $options
     */
    protected function client(FakeHttp $http, array $options = []): StreamFarm
    {
        $factory = new Psr17Factory();

        /** @phpstan-ignore argument.type (the options are the test's) */
        return new StreamFarm(self::API_KEY, $options + [
            'baseUrl' => self::BASE_URL,
            'httpClient' => $http,
            'requestFactory' => $factory,
            'streamFactory' => $factory,
            'sleep' => function (float $seconds): void {
                $this->slept[] = $seconds;
            },
        ]);
    }

    /**
     * The API's OpenAPI document (spec/openapi.json), decoded as arrays.
     *
     * @return array<string, mixed>
     */
    protected static function spec(): array
    {
        static $spec = null;
        if (null === $spec) {
            $spec = json_decode((string) file_get_contents(__DIR__ . '/../../spec/openapi.json'), true, 512, \JSON_THROW_ON_ERROR);
        }
        \assert(\is_array($spec));

        /** @var array<string, mixed> $spec */
        return $spec;
    }

    /**
     * The value at `$keys` inside decoded JSON; null where a step is missing.
     */
    protected static function dig(mixed $value, string|int ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (!\is_array($value) || !\array_key_exists($key, $value)) {
                return null;
            }
            $value = $value[$key];
        }

        return $value;
    }

    /**
     * The object at `$keys` inside decoded JSON.
     *
     * @return array<string, mixed>
     */
    protected static function digObject(mixed $value, string|int ...$keys): array
    {
        $found = self::dig($value, ...$keys);
        \assert(\is_array($found), 'no object at ' . implode('.', $keys));

        /** @var array<string, mixed> $found */
        return $found;
    }
}
