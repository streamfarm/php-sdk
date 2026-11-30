<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Unit;

use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use StreamFarm\Exception;
use StreamFarm\Http\ResponseInfo;
use StreamFarm\StreamFarm;

final class TransportTest extends TestCase
{
    private const S = '7f3c9a1e-2b4d-4e6f-8a0b-1c2d3e4f5a6b';

    public function testSendsTheKeyJsonAndTheSdkInTheUserAgent(): void
    {
        $http = new FakeHttp(FakeHttp::json(['item' => self::stream()], 201));
        $this->client($http, ['userAgent' => 'my-bot/1.2'])->streams->create(['name' => 'Эфир', 'regionUuid' => self::S]);

        $request = $http->request();
        self::assertSame('POST', $request->getMethod());
        self::assertSame(self::BASE_URL . '/streams', (string) $request->getUri());
        self::assertSame('Bearer ' . self::API_KEY, $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame(\sprintf('streamfarm-php/%s php/%s my-bot/1.2', StreamFarm::VERSION, \PHP_VERSION), $request->getHeaderLine('User-Agent'));
        self::assertSame('{"name":"Эфир","regionUuid":"' . self::S . '"}', (string) $request->getBody());
    }

    public function testSendsNoBodyWithoutOne(): void
    {
        $http = new FakeHttp(FakeHttp::json(['item' => self::platform()]));
        $this->client($http)->platforms->enable(self::S, self::S);
        self::assertSame('', (string) $http->request()->getBody());
        self::assertFalse($http->request()->hasHeader('Content-Type'));
    }

    public function testBuildsTheQueryWithDatesInUtcAndListsWithCommas(): void
    {
        $http = new FakeHttp(FakeHttp::json(['items' => []]));
        $sf = $this->client($http);
        $sf->comments->list(self::S, since: new \DateTimeImmutable('2026-11-30T10:00:00+06:00'), platformTypes: ['twitch', 'vk']);
        self::assertSame('since=2026-11-30T04%3A00%3A00.000Z&platformType=twitch%2Cvk', $http->request()->getUri()->getQuery());

        $sf->comments->list(self::S, platformTypes: []);
        self::assertSame('', $http->request()->getUri()->getQuery());
    }

    public function testEncodesIdsIntoThePathAndRefusesAnEmptyOne(): void
    {
        $http = new FakeHttp(FakeHttp::json(null, 204));
        $sf = $this->client($http);
        $sf->studio->removeParticipant(self::S, 'guest/1?x');
        self::assertSame('/streams/' . self::S . '/studio/participants/guest%2F1%3Fx', $http->path());

        $this->expectException(Exception\InvalidArgumentException::class);
        $this->expectExceptionMessage('streamId is required');
        // An empty id would turn GET /streams/{id} into the list.
        $sf->streams->get('');
    }

    public function testRefusesADotIdThatWouldReachTheStream(): void
    {
        $http = new FakeHttp(FakeHttp::json(null, 204));
        $sf = $this->client($http);
        foreach ([
            'adId' => static fn() => $sf->ads->delete(self::S, '..'),
            'platformId' => static fn() => $sf->platforms->delete(self::S, '.'),
            'identity' => static fn() => $sf->studio->removeParticipant(self::S, '..'),
        ] as $name => $call) {
            try {
                $call();
                self::fail("$name: no exception");
            } catch (Exception\InvalidArgumentException $error) {
                self::assertStringStartsWith("$name can't be", $error->getMessage());
            }
        }
        self::assertCount(0, $http->requests);
        // Dots inside an id are just characters.
        $sf->studio->removeParticipant(self::S, '...');
        self::assertSame('/streams/' . self::S . '/studio/participants/...', $http->path());
    }

    public function testKeepsTheKeyOutOfDumpsAndExceptions(): void
    {
        $http = new FakeHttp(static fn(RequestInterface $request) => new class ('Connection refused', $request) extends \RuntimeException implements NetworkExceptionInterface {
            public function __construct(string $message, private readonly RequestInterface $request)
            {
                parent::__construct($message);
            }

            public function getRequest(): RequestInterface
            {
                return $this->request;
            }
        });
        $sf = $this->client($http, ['maxRetries' => 0]);
        self::assertStringNotContainsString(self::API_KEY, print_r($sf, true));
        self::assertStringNotContainsString(self::API_KEY, print_r($sf->comments, true));
        ob_start();
        var_dump($sf);
        self::assertStringNotContainsString(self::API_KEY, (string) ob_get_clean());
        try {
            $sf->regions->list();
            self::fail('no exception');
        } catch (Exception\ConnectionException $error) {
            // The client's exception kept the request with its Authorization header: it isn't in the chain.
            self::assertStringNotContainsString(self::API_KEY, print_r($error, true));
        }
    }

    public function testRefusesABodyThatCannotBeJson(): void
    {
        $http = new FakeHttp(FakeHttp::json(['item' => self::stream()]));
        $this->expectException(Exception\InvalidArgumentException::class);
        $this->expectExceptionMessage("The request body can't be JSON");
        // A Cyrillic name cut in the middle of a letter.
        $this->client($http)->streams->update(self::S, ['name' => substr('Эфир', 0, 3)]);
    }

    public function testBansWithAJsonObjectEvenWithoutADuration(): void
    {
        $http = new FakeHttp(FakeHttp::json(null, 204));
        $this->client($http)->comments->ban(self::S, self::S);
        self::assertSame('{}', (string) $http->request()->getBody());
        self::assertSame('application/json', $http->request()->getHeaderLine('Content-Type'));
    }

    public function testReachesAnyRouteWithRequest(): void
    {
        $http = new FakeHttp(FakeHttp::json(['item' => ['ok' => true]]));
        $answer = $this->client($http)->request('post', 'streams/x/new-thing', ['a' => 1], ['b' => 2]);
        self::assertSame(['item' => ['ok' => true]], $answer);
        self::assertSame(self::BASE_URL . '/streams/x/new-thing?a=1', (string) $http->request()->getUri());
        self::assertSame('{"b":2}', (string) $http->request()->getBody());
    }

    public function testTakesTheKeyFromTheEnvironment(): void
    {
        putenv('STREAMFARM_API_KEY=' . self::API_KEY);
        try {
            $http = new FakeHttp(FakeHttp::json(['items' => []]));
            $sf = new StreamFarm(null, ['baseUrl' => self::BASE_URL, 'httpClient' => $http]);
            $sf->regions->list();
            self::assertSame('Bearer ' . self::API_KEY, $http->request()->getHeaderLine('Authorization'));
        } finally {
            putenv('STREAMFARM_API_KEY');
        }
    }

    /**
     * @return iterable<string, array{string|null, array<string, mixed>, string}>
     */
    public static function badSetups(): iterable
    {
        yield 'no key' => [null, [], 'No API key'];
        yield 'whitespace' => [self::API_KEY . "\n", [], 'printable ASCII'];
        yield 'a NUL' => ["sf_\0x", [], 'printable ASCII'];
        yield "the README's placeholder" => ['sf_…', [], 'printable ASCII'];
        yield 'a header in the User-Agent' => [self::API_KEY, ['userAgent' => "bot\r\nX-Evil: 1"], 'userAgent'];
        yield 'a newline after the User-Agent' => [self::API_KEY, ['userAgent' => "bot\n"], 'userAgent'];
        yield 'base URL' => [self::API_KEY, ['baseUrl' => 'api.streamfarm.ru'], 'baseUrl'];
        yield 'timeout' => [self::API_KEY, ['timeout' => -1], 'timeout'];
        yield 'an option misspelled' => [self::API_KEY, ['maxRetry' => 1], 'Unknown option: maxRetry'];
    }

    /**
     * @param array<string, mixed> $options
     */
    #[DataProvider('badSetups')]
    public function testRefusesToStartWrong(?string $key, array $options, string $message): void
    {
        $this->expectException(Exception\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        /** @phpstan-ignore argument.type (wrong on purpose) */
        new StreamFarm($key, $options);
    }

    public function testWorksAgainstProductionByDefault(): void
    {
        self::assertSame('https://api.streamfarm.ru/api/public/v1', (new StreamFarm(self::API_KEY))->baseUrl());
    }

    /**
     * @return iterable<string, array{int, string, class-string<Exception\ApiException>}>
     */
    public static function errors(): iterable
    {
        yield '400' => [400, 'bad_request', Exception\ValidationException::class];
        yield '401' => [401, 'unauthorized', Exception\AuthenticationException::class];
        yield '403' => [403, 'plan_limit', Exception\PermissionException::class];
        yield '404' => [404, 'not_found', Exception\NotFoundException::class];
        yield '409' => [409, 'stream_not_live', Exception\ConflictException::class];
        yield '422' => [422, 'ad_incomplete', Exception\ValidationException::class];
        yield '429' => [429, 'rate_limited', Exception\RateLimitException::class];
        yield '500' => [500, 'internal_error', Exception\ServerException::class];
        yield '502' => [502, 'platform_refused', Exception\ServerException::class];
    }

    /**
     * @param class-string<Exception\ApiException> $class
     */
    #[DataProvider('errors')]
    public function testThrowsTheClassOfTheStatus(int $status, string $code, string $class): void
    {
        $details = ['limit' => 'streams', 'max' => 1, 'current' => 1];
        $http = new FakeHttp(FakeHttp::error($status, $code, 'Refused', ['Retry-After' => '120'], $details));
        try {
            $this->client($http, ['maxRetries' => 0])->streams->get(self::S);
            self::fail('no exception');
        } catch (Exception\ApiException $error) {
            self::assertInstanceOf($class, $error);
            self::assertInstanceOf(Exception\StreamFarmException::class, $error);
            self::assertSame($status, $error->getStatus());
            self::assertSame($status, $error->getCode());
            self::assertSame($code, $error->getErrorCode());
            self::assertSame($details, $error->getDetails());
            self::assertSame('corr-1', $error->getCorrelationId());
            self::assertSame('GET', $error->getMethod());
            self::assertSame('/streams/' . self::S, $error->getPath());
            self::assertSame("$status $code: Refused (GET /streams/" . self::S . ')', $error->getMessage());
        }
    }

    public function testKeepsTheRateLimitAndRetryAfter(): void
    {
        $http = new FakeHttp(FakeHttp::error(429, 'rate_limited', 'slow down', [
            'Retry-After' => '61', 'X-RateLimit-Limit' => '120', 'X-RateLimit-Remaining' => '0', 'X-RateLimit-Reset' => '61',
        ]));
        try {
            $this->client($http)->streams->get(self::S);
            self::fail('no exception');
        } catch (Exception\RateLimitException $error) {
            self::assertSame(61, $error->getRetryAfter());
            self::assertSame(120, $error->getRateLimit()?->limit);
            self::assertSame(0, $error->getRateLimit()->remaining);
            self::assertSame(61, $error->getRateLimit()->resetSec);
        }
    }

    public function testReadsAnAnswerThatIsNotTheApiJsonByItsStatus(): void
    {
        $http = new FakeHttp(new Response(502, [], '<html>Bad Gateway</html>'));
        try {
            $this->client($http, ['maxRetries' => 0])->streams->get(self::S);
            self::fail('no exception');
        } catch (Exception\ServerException $error) {
            self::assertSame('http_error', $error->getErrorCode());
            self::assertSame('502 http_error: HTTP 502 Bad Gateway (GET /streams/' . self::S . ')', $error->getMessage());
        }
    }

    public function testRefusesAnAnswerItCannotRead(): void
    {
        $http = new FakeHttp(new Response(200, [], 'not json'), FakeHttp::json(['item' => ['uuid' => 'x']]));
        $sf = $this->client($http);
        try {
            $sf->streams->get(self::S);
            self::fail('not JSON');
        } catch (Exception\UnexpectedResponseException $error) {
            self::assertStringContainsString('not JSON', $error->getMessage());
        }
        $this->expectException(Exception\UnexpectedResponseException::class);
        $this->expectExceptionMessage('StreamFarm\Model\Stream: the answer has no name');
        $sf->streams->get(self::S);
    }

    public function testNeverPutsTheKeyIntoAnException(): void
    {
        $http = new FakeHttp(FakeHttp::error(401, 'unauthorized', "The API key isn't valid"), self::networkError('Connection refused'));
        $sf = $this->client($http, ['maxRetries' => 0]);
        foreach ([1, 2] as $_) {
            try {
                $sf->regions->list();
                self::fail('no exception');
            } catch (Exception\StreamFarmException $error) {
                self::assertStringNotContainsString(self::API_KEY, $error->getMessage());
                self::assertStringNotContainsString(self::API_KEY, (string) $error);
            }
        }
    }

    public function testRetriesA429OfAnyMethodAfterRetryAfter(): void
    {
        $http = new FakeHttp(FakeHttp::error(429, 'rate_limited', 'slow', ['Retry-After' => '3']), FakeHttp::json(['item' => self::stream()], 201));
        $this->client($http)->streams->create(['name' => 'x', 'regionUuid' => self::S]);
        self::assertSame(['POST', 'POST'], array_map(static fn(RequestInterface $r): string => $r->getMethod(), $http->requests));
        self::assertCount(1, $this->slept);
        self::assertGreaterThanOrEqual(3.0, $this->slept[0]);
        self::assertLessThan(3.3, $this->slept[0]);
    }

    public function testThrowsA429AskingToWaitOverAMinuteAtOnce(): void
    {
        $http = new FakeHttp(FakeHttp::error(429, 'rate_limited', 'slow', ['Retry-After' => '120']));
        try {
            $this->client($http)->regions->list();
            self::fail('no exception');
        } catch (Exception\RateLimitException) {
            self::assertCount(1, $http->requests);
            self::assertSame([], $this->slept);
        }
    }

    public function testRetriesAGetWhenTheMediaServerDidNotAnswerOrTheApiRestarts(): void
    {
        $http = new FakeHttp(FakeHttp::error(502, 'core_unavailable'), new Response(502, [], 'Bad Gateway'), FakeHttp::json(['item' => self::stream()]));
        self::assertSame(self::S, $this->client($http)->streams->get(self::S)->uuid);
        self::assertCount(3, $http->requests);
        self::assertCount(2, $this->slept);
    }

    public function testRetriesADeleteAndAPutAfterAConnectionError(): void
    {
        $http = new FakeHttp(
            self::networkError('Connection reset'),
            FakeHttp::json(null, 204),
            self::networkError('Connection reset'),
            FakeHttp::json(['item' => self::platform()]),
        );
        $sf = $this->client($http);
        $sf->platforms->delete(self::S, self::S);
        $sf->platforms->setDestination(self::S, self::S, 'rtmp://a', 'k');
        self::assertSame(['DELETE', 'DELETE', 'PUT', 'PUT'], array_map(static fn(RequestInterface $r): string => $r->getMethod(), $http->requests));
    }

    public function testDoesNotRetryAPostOrPatchThatFailedOnTheServer(): void
    {
        $http = new FakeHttp(FakeHttp::error(502, 'core_unavailable'));
        $sf = $this->client($http);
        foreach ([
            static fn() => $sf->overlay->show(self::S, self::S),
            static fn() => $sf->streams->update(self::S, ['name' => 'x']),
        ] as $call) {
            try {
                $call();
                self::fail('no exception');
            } catch (Exception\ServerException) {
            }
        }
        self::assertCount(2, $http->requests);
        self::assertSame([], $this->slept);
    }

    public function testDoesNotRetryWhatAnotherTryWouldNotChange(): void
    {
        $http = new FakeHttp(FakeHttp::error(502, 'platform_quota_exceeded'), FakeHttp::error(500, 'internal_error'), FakeHttp::error(404, 'not_found'));
        $sf = $this->client($http);
        foreach ([static fn() => $sf->comments->delete(self::S, self::S), static fn() => $sf->streams->get(self::S), static fn() => $sf->streams->get(self::S)] as $call) {
            try {
                $call();
                self::fail('no exception');
            } catch (Exception\ApiException) {
            }
        }
        self::assertCount(3, $http->requests);
    }

    public function testGivesUpAfterMaxRetries(): void
    {
        $http = new FakeHttp(FakeHttp::error(503, 'http_error'));
        try {
            $this->client($http, ['maxRetries' => 3])->regions->list();
            self::fail('no exception');
        } catch (Exception\ServerException) {
            self::assertCount(4, $http->requests);
            self::assertCount(3, $this->slept);
        }
    }

    public function testTellsATimeoutFromOtherConnectionErrors(): void
    {
        $http = new FakeHttp(self::networkError('cURL error 28: Operation timed out after 30001 milliseconds'), self::networkError('Could not resolve host'));
        $sf = $this->client($http, ['maxRetries' => 0]);
        try {
            $sf->regions->list();
            self::fail('no exception');
        } catch (Exception\TimeoutException $error) {
            self::assertInstanceOf(Exception\ConnectionException::class, $error);
            // The client's exception by class and message, not itself: it keeps the request and its Authorization.
            self::assertNotInstanceOf(NetworkExceptionInterface::class, $error->getPrevious());
            self::assertStringContainsString('cURL error 28', (string) $error->getPrevious()?->getMessage());
        }
        $this->expectException(Exception\ConnectionException::class);
        $this->expectExceptionMessage('The request failed: Could not resolve host (GET /regions)');
        $sf->regions->list();
    }

    public function testTakesABodyThatBrokeOffWhileReadAsNoAnswer(): void
    {
        // Symfony's client streams the body: a dropped connection or the time
        // running out shows while reading it, as an exception or a warning.
        $throwing = self::createStub(\Psr\Http\Message\StreamInterface::class);
        $throwing->method('__toString')->willThrowException(new \RuntimeException('Connection reset by peer'));
        $warning = self::createStub(\Psr\Http\Message\StreamInterface::class);
        $warning->method('__toString')->willReturnCallback(static function (): string {
            trigger_error('Max duration was reached for "https://api.test/api/public/v1/regions".', \E_USER_WARNING);

            return '{"items": [';
        });
        $http = new FakeHttp((new Response(200))->withBody($throwing), (new Response(200))->withBody($warning), FakeHttp::json(['items' => []]));
        $sf = $this->client($http, ['maxRetries' => 0]);
        try {
            $sf->regions->list();
            self::fail('no exception');
        } catch (Exception\ConnectionException $error) {
            self::assertNotInstanceOf(Exception\TimeoutException::class, $error);
            self::assertSame('The answer broke off: Connection reset by peer (GET /regions)', $error->getMessage());
        }
        try {
            $sf->regions->list();
            self::fail('no exception');
        } catch (Exception\TimeoutException $error) {
            self::assertStringStartsWith('The answer broke off: Max duration was reached', $error->getMessage());
        }
        // A GET whose answer broke off is retried.
        $retried = new FakeHttp((new Response(200))->withBody($throwing), FakeHttp::json(['items' => []]));
        self::assertSame([], $this->client($retried)->regions->list());
        self::assertCount(2, $retried->requests);
    }

    public function testTakesSymfonysMaxDurationForATimeout(): void
    {
        $http = new FakeHttp(self::networkError('Max duration was reached for "https://api.test/api/public/v1/regions".'));
        $this->expectException(Exception\TimeoutException::class);
        $this->client($http, ['maxRetries' => 0])->regions->list();
    }

    public function testReportsEveryAnswerAndSurvivesAHookThatThrows(): void
    {
        /** @var list<ResponseInfo> $seen */
        $seen = [];
        $http = new FakeHttp(
            FakeHttp::error(503, 'http_error'),
            FakeHttp::json(['items' => []], 200, ['X-RateLimit-Limit' => '120', 'X-RateLimit-Remaining' => '119', 'X-RateLimit-Reset' => '60']),
        );
        $sf = $this->client($http, ['onResponse' => static function (ResponseInfo $info) use (&$seen): void {
            $seen[] = $info;
            throw new \RuntimeException('a broken logger');
        }]);
        self::assertSame([], $sf->regions->list());
        self::assertSame([[503, 0], [200, 1]], array_map(static fn(ResponseInfo $i): array => [$i->status, $i->attempt], $seen));
        self::assertSame('/regions', $seen[1]->path);
        self::assertSame('corr-1', $seen[1]->correlationId);
        self::assertSame(119, $seen[1]->rateLimit?->remaining);
    }

    private static function networkError(string $message): NetworkExceptionInterface
    {
        return new class ($message) extends \RuntimeException implements NetworkExceptionInterface {
            public function getRequest(): RequestInterface
            {
                return new \Nyholm\Psr7\Request('GET', 'https://api.test');
            }
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function stream(): array
    {
        $example = self::digObject(self::spec(), 'paths', '/streams/{streamId}', 'get', 'responses', '200', 'content', 'application/json', 'example', 'item');
        $example['uuid'] = self::S;

        return $example;
    }

    /**
     * @return array<string, mixed>
     */
    private static function platform(): array
    {
        return self::digObject(self::spec(), 'paths', '/streams/{streamId}/platforms', 'post', 'responses', '201', 'content', 'application/json', 'example', 'item');
    }
}
