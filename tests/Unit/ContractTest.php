<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use StreamFarm\Model\Model;
use StreamFarm\Model\Page;
use StreamFarm\StreamFarm;

/**
 * The SDK against the API's OpenAPI document (spec/openapi.json): every
 * operation has its method, each sends the method, path, query and body the
 * document describes, and reads the document's example answer.
 */
final class ContractTest extends TestCase
{
    private const S = '7f3c9a1e-2b4d-4e6f-8a0b-1c2d3e4f5a6b';
    private const P = '9d2e5b70-4c1f-4e8a-a3d6-7f0b2c9e1a58';
    private const A = '3a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d';
    private const C = 'c1d2e3f4-a5b6-4c7d-8e9f-0a1b2c3d4e5f';
    private const I = 'e4b7a912-3c5d-4f6e-8a1b-9c0d2e3f4a5b';
    private const PARAMS = ['streamId' => self::S, 'platformId' => self::P, 'adId' => self::A, 'commentId' => self::C, 'inviteId' => self::I, 'identity' => 'guest a/1', 'tier' => 'medium'];

    /**
     * Each operation's SDK calls; together their queries use every parameter the operation has.
     *
     * @return array<string, list<\Closure(StreamFarm, array<string, mixed>): mixed>>
     */
    private static function calls(): array
    {
        $s = self::S;

        return [
            'get' => [static fn(StreamFarm $sf) => $sf->keyInfo()],
            'getRegions' => [static fn(StreamFarm $sf) => $sf->regions->list()],
            'getConnections' => [static fn(StreamFarm $sf) => $sf->connections->list()],
            'getStreams' => [static fn(StreamFarm $sf) => $sf->streams->list(page: 2, size: 10, search: 'вечер')],
            /** @phpstan-ignore argument.type (the document's example) */
            'postStreams' => [static fn(StreamFarm $sf, array $body) => $sf->streams->create($body)],
            'getStreamsByStreamId' => [static fn(StreamFarm $sf) => $sf->streams->get($s)],
            /** @phpstan-ignore argument.type */
            'patchStreamsByStreamId' => [static fn(StreamFarm $sf, array $body) => $sf->streams->update($s, $body)],
            'deleteStreamsByStreamId' => [static fn(StreamFarm $sf) => $sf->streams->delete($s)],
            'postStreamsByStreamIdActivate' => [static fn(StreamFarm $sf) => $sf->streams->activate($s)],
            'getStreamsByStreamIdCredentials' => [static fn(StreamFarm $sf) => $sf->streams->credentials($s)],
            'postStreamsByStreamIdCredentialsRegenerate' => [static fn(StreamFarm $sf) => $sf->streams->regenerateCredentials($s)],
            'getStreamsByStreamIdObsProfiles' => [
                static fn(StreamFarm $sf) => $sf->streams->obsProfiles($s),
                static fn(StreamFarm $sf) => $sf->streams->obsProfiles($s, orientation: 'vertical'),
            ],
            'getStreamsByStreamIdObsProfilesByTier' => [
                static fn(StreamFarm $sf) => $sf->streams->obsProfile($s, 'medium'),
                static fn(StreamFarm $sf) => $sf->streams->obsProfile($s, 'medium', orientation: 'vertical', encoder: 'nvidia', withKey: true, lang: 'en'),
            ],
            'getStreamsByStreamIdPlatforms' => [static fn(StreamFarm $sf) => $sf->platforms->list($s)],
            /** @phpstan-ignore argument.type */
            'postStreamsByStreamIdPlatforms' => [static fn(StreamFarm $sf, array $body) => $sf->platforms->add($s, $body)],
            'putStreamsByStreamIdPlatformsByPlatformIdDestination' => [static fn(StreamFarm $sf, array $body) => $sf->platforms->setDestination($s, self::P, self::str($body, 'server'), self::str($body, 'key'))],
            'postStreamsByStreamIdPlatformsByPlatformIdEnable' => [static fn(StreamFarm $sf) => $sf->platforms->enable($s, self::P)],
            'postStreamsByStreamIdPlatformsByPlatformIdDisable' => [static fn(StreamFarm $sf) => $sf->platforms->disable($s, self::P)],
            'deleteStreamsByStreamIdPlatformsByPlatformId' => [static fn(StreamFarm $sf) => $sf->platforms->delete($s, self::P)],
            'getStreamsByStreamIdAds' => [static fn(StreamFarm $sf) => $sf->ads->list($s)],
            /** @phpstan-ignore argument.type */
            'postStreamsByStreamIdAds' => [static fn(StreamFarm $sf, array $body) => $sf->ads->create($s, $body)],
            /** @phpstan-ignore argument.type */
            'patchStreamsByStreamIdAdsByAdId' => [static fn(StreamFarm $sf, array $body) => $sf->ads->update($s, self::A, $body)],
            'deleteStreamsByStreamIdAdsByAdId' => [static fn(StreamFarm $sf) => $sf->ads->delete($s, self::A)],
            'getStreamsByStreamIdOverlay' => [static fn(StreamFarm $sf) => $sf->overlay->get($s)],
            'postStreamsByStreamIdOverlayShow' => [static fn(StreamFarm $sf, array $body) => $sf->overlay->show($s, self::str($body, 'adUuid'), self::intOrNull($body, 'durationSec'))],
            'postStreamsByStreamIdOverlayHide' => [static fn(StreamFarm $sf) => $sf->overlay->hide($s)],
            'getStreamsByStreamIdComments' => [
                static fn(StreamFarm $sf) => $sf->comments->list($s, after: self::C, limit: 50, platformTypes: ['twitch', 'youtube']),
                static fn(StreamFarm $sf) => $sf->comments->list($s, since: new \DateTimeImmutable('2026-10-19T15:00:00Z')),
            ],
            'getStreamsByStreamIdCommentsCounts' => [static fn(StreamFarm $sf) => $sf->comments->counts($s, since: '2026-10-19T15:00:00Z', platformTypes: ['twitch'])],
            'getStreamsByStreamIdCommentsDeleted' => [static fn(StreamFarm $sf) => $sf->comments->listDeleted($s, since: '2026-10-19T15:00:00Z', limit: 10)],
            'deleteStreamsByStreamIdCommentsByCommentId' => [static fn(StreamFarm $sf) => $sf->comments->delete($s, self::C)],
            'postStreamsByStreamIdCommentsByCommentIdBan' => [static fn(StreamFarm $sf, array $body) => $sf->comments->ban($s, self::C, self::intOrNull($body, 'durationSec'))],
            'getStreamsByStreamIdStudio' => [static fn(StreamFarm $sf) => $sf->studio->get($s)],
            'getStreamsByStreamIdStudioParticipants' => [static fn(StreamFarm $sf) => $sf->studio->participants($s)],
            'deleteStreamsByStreamIdStudioParticipantsByIdentity' => [static fn(StreamFarm $sf) => $sf->studio->removeParticipant($s, 'guest a/1')],
            'getStreamsByStreamIdStudioInvites' => [static fn(StreamFarm $sf) => $sf->studio->invites($s)],
            'postStreamsByStreamIdStudioInvites' => [static fn(StreamFarm $sf, array $body) => $sf->studio->createInvite($s, self::strOrNull($body, 'label'), self::intOrNull($body, 'maxUses'), self::intOrNull($body, 'expiresInHours'))],
            'deleteStreamsByStreamIdStudioInvitesByInviteId' => [static fn(StreamFarm $sf) => $sf->studio->revokeInvite($s, self::I)],
            'postStreamsByStreamIdStudioToken' => [static fn(StreamFarm $sf) => $sf->studio->hostToken($s)],
            'getStats' => [static fn(StreamFarm $sf) => $sf->stats->get(from: '2026-11-01', to: '2026-11-30', interval: 'day', timeZone: 'Europe/Moscow', streamUuid: $s)],
            'getBroadcasts' => [static fn(StreamFarm $sf) => $sf->broadcasts->list(page: 1, size: 20, streamUuid: $s, from: '2026-11-01T00:00:00Z', to: new \DateTimeImmutable('2026-12-01T00:00:00Z'))],
            'getAccountPlan' => [static fn(StreamFarm $sf) => $sf->account->plan()],
            'getAccountPayments' => [static fn(StreamFarm $sf) => $sf->account->payments(page: 1, size: 20)],
        ];
    }

    /**
     * @return iterable<string, array{string, string, array<string, mixed>}>
     */
    public static function operations(): iterable
    {
        $paths = self::spec()['paths'];
        \assert(\is_array($paths));
        foreach ($paths as $path => $ops) {
            \assert(\is_array($ops));
            foreach ($ops as $method => $op) {
                \assert(\is_array($op) && \is_string($op['operationId'] ?? null));
                /** @var array<string, mixed> $op */
                yield \sprintf('%s %s', strtoupper((string) $method), $path) => [strtoupper((string) $method), (string) $path, $op];
            }
        }
    }

    public function testEveryOperationHasACallAndNoCallIsForOneThatIsGone(): void
    {
        $ids = [];
        foreach (self::operations() as [, , $op]) {
            $ids[] = $op['operationId'];
        }
        sort($ids);
        $calls = array_keys(self::calls());
        sort($calls);
        self::assertSame($ids, $calls);
    }

    /**
     * @param array<string, mixed> $op
     */
    #[DataProvider('operations')]
    public function testOperation(string $method, string $path, array $op): void
    {
        $status = 200;
        $example = null;
        foreach (self::digObject($op, 'responses') as $code => $response) {
            if (str_starts_with((string) $code, '2')) {
                $status = (int) $code;
                $example = self::dig($response, 'content', 'application/json', 'example');
                break;
            }
        }
        $body = self::dig($op, 'requestBody', 'content', 'application/json', 'example');
        $operationId = self::dig($op, 'operationId');
        \assert(\is_string($operationId));
        $calls = self::calls()[$operationId] ?? [];
        self::assertNotEmpty($calls);

        $sentQuery = [];
        foreach ($calls as $call) {
            $http = new FakeHttp(FakeHttp::json($example, $status));
            /** @var array<string, mixed> $bodyArgument */
            $bodyArgument = \is_array($body) ? $body : [];
            $result = $call($this->client($http), $bodyArgument);

            self::assertCount(1, $http->requests);
            $request = $http->request();
            self::assertSame($method, $request->getMethod());
            $expectedPath = preg_replace_callback('/\{(\w+)\}/', static fn(array $m): string => rawurlencode(self::PARAMS[$m[1]]), $path);
            self::assertSame('/api/public/v1' . $expectedPath, $request->getUri()->getPath());
            if (null !== $body) {
                self::assertEquals($body, $http->body());
            } else {
                self::assertSame('', (string) $request->getBody());
            }
            parse_str($request->getUri()->getQuery(), $query);
            $sentQuery = array_merge($sentQuery, array_keys($query));
            self::assertEquals(self::unwrapped($operationId, $example), self::plain($result));
        }

        $declared = [];
        foreach ((array) self::dig($op, 'parameters') as $parameter) {
            if ('query' === self::dig($parameter, 'in') && \is_string($name = self::dig($parameter, 'name'))) {
                $declared[] = $name;
            }
        }
        $sentQuery = array_values(array_unique($sentQuery));
        sort($sentQuery);
        sort($declared);
        self::assertSame($declared, $sentQuery);
    }

    /** What the SDK reads from an answer: unwrapped as each method documents. */
    private static function unwrapped(string $operationId, mixed $example): mixed
    {
        if (!\is_array($example) || 'postStreamsByStreamIdStudioInvites' === $operationId || isset($example['pagination'])) {
            return $example;
        }

        return $example['item'] ?? $example['items'] ?? $example['key'] ?? $example;
    }

    /** A result as plain arrays, to compare with the document's example. */
    private static function plain(mixed $result): mixed
    {
        if ($result instanceof Page) {
            return ['items' => self::plain($result->items), 'pagination' => $result->pagination->toArray()];
        }
        if ($result instanceof Model) {
            return $result->toArray();
        }
        if (\is_array($result)) {
            return array_map(self::plain(...), $result);
        }

        return $result;
    }

    /**
     * @param array<mixed> $body
     */
    private static function str(array $body, string $key): string
    {
        $value = $body[$key] ?? null;
        \assert(\is_string($value));

        return $value;
    }

    /**
     * @param array<mixed> $body
     */
    private static function strOrNull(array $body, string $key): ?string
    {
        return isset($body[$key]) ? self::str($body, $key) : null;
    }

    /**
     * @param array<mixed> $body
     */
    private static function intOrNull(array $body, string $key): ?int
    {
        $value = $body[$key] ?? null;
        \assert(null === $value || \is_int($value));

        return $value;
    }
}
