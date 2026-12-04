<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Live;

use PHPUnit\Framework\TestCase;
use StreamFarm\ErrorCode;
use StreamFarm\Exception\ApiException;
use StreamFarm\Exception\PermissionException;
use StreamFarm\Model\ApiKeyInfo;
use StreamFarm\PlatformType;
use StreamFarm\Scope;
use StreamFarm\StreamCategory;
use StreamFarm\StreamFarm;

/**
 * The SDK against a real API: `composer test:live` with
 *
 *   STREAMFARM_API_KEY   a key (sf_…); its scopes decide what is checked
 *   STREAMFARM_BASE_URL  by default production; a local stack: http://localhost:3001/api/public/v1
 *   STREAMFARM_WRITE=1   also make a temporary stream (with a platform, an ad and an
 *                        invitation) and delete it at the end; needs streams:write
 *
 * Every answer goes through the SDK's models, which refuse a field missing
 * or of another type than the document says.
 */
final class LiveTest extends TestCase
{
    private static ?StreamFarm $sf = null;
    private static ?ApiKeyInfo $key = null;

    protected function setUp(): void
    {
        if (!getenv('STREAMFARM_API_KEY')) {
            self::markTestSkipped('No STREAMFARM_API_KEY');
        }
        if (null === self::$sf) {
            $baseUrl = getenv('STREAMFARM_BASE_URL');
            self::$sf = new StreamFarm(null, ($baseUrl ? ['baseUrl' => $baseUrl] : []) + ['userAgent' => 'sdk-live-test']);
            self::$key = self::$sf->keyInfo();
        }
    }

    public function testKnowsTheKeyAndTheRegions(): void
    {
        self::assertNotSame('', self::key()->prefix);
        foreach (self::sf()->regions->list() as $region) {
            self::assertNotSame('', $region->uuid);
        }
    }

    public function testReadsWhatTheKeyMayRead(): void
    {
        $sf = self::sf();
        self::withScope(Scope::CONNECTIONS_READ, static fn() => $sf->connections->list());
        self::withScope(Scope::STREAMS_READ, static function () use ($sf): void {
            $page = $sf->streams->list(size: 5);
            if (null !== ($first = $page->items[0] ?? null)) {
                self::assertSame($first->uuid, $sf->streams->get($first->uuid)->uuid);
            }
            $sf->stats->get(interval: 'month');
            $sf->broadcasts->list(size: 5);
        });
        self::withScope(Scope::BILLING_READ, static function () use ($sf): void {
            $sf->account->plan();
            $sf->account->payments(size: 5);
        });
        $this->addToAssertionCount(1);
    }

    public function testATemporaryStream(): void
    {
        $key = self::key();
        if ('1' !== getenv('STREAMFARM_WRITE') || !\in_array(Scope::STREAMS_WRITE, $key->scopes, true) || null !== $key->streamUuids) {
            self::markTestSkipped('STREAMFARM_WRITE=1 and a key with streams:write for all streams');
        }
        $sf = self::sf();
        $region = $sf->regions->list()[0] ?? null;
        if (null === $region) {
            self::markTestSkipped('No region');
        }
        try {
            $stream = $sf->streams->create(['name' => 'SDK test ' . date(DATE_ATOM), 'regionUuid' => $region->uuid, 'category' => StreamCategory::EDUCATION]);
        } catch (PermissionException $error) {
            if (ErrorCode::PLAN_LIMIT !== $error->getErrorCode()) {
                throw $error;
            }
            self::markTestSkipped("No temporary stream: {$error->getMessage()}");
        }
        try {
            self::assertSame('SDK test, renamed', $sf->streams->update($stream->uuid, ['name' => 'SDK test, renamed', 'enableComments' => false])->name);
            self::withScope(Scope::STREAMS_CREDENTIALS, static function () use ($sf, $stream): void {
                $credentials = $sf->streams->credentials($stream->uuid);
                self::assertStringStartsWith('rtmp://', $credentials->rtmp->url);
                // A new key for the test's own stream: the same server and first half, another secret.
                $renewed = $sf->streams->regenerateCredentials($stream->uuid);
                self::assertSame($credentials->rtmp->server, $renewed->rtmp->server);
                self::assertNotSame($credentials->rtmp->key, $renewed->rtmp->key);
                self::assertSame(explode('/', $credentials->rtmp->key)[0], explode('/', $renewed->rtmp->key)[0]);
                // The ready-made OBS profile carries that key only when asked for.
                $tiers = $sf->streams->obsProfiles($stream->uuid);
                self::assertNotEmpty($tiers);
                $profile = $sf->streams->obsProfile($stream->uuid, $tiers[0]->tier, withKey: true);
                $service = array_values(array_filter($profile->files, static fn($file) => 'service.json' === $file->name))[0];
                self::assertStringContainsString($renewed->rtmp->key, $service->content);
                $keyless = $sf->streams->obsProfile($stream->uuid, $tiers[0]->tier);
                self::assertStringNotContainsString($renewed->rtmp->key, implode("\n", array_map(static fn($file) => $file->content, $keyless->files)));
            });

            self::withScope(Scope::PLATFORMS_WRITE, static function () use ($sf, $stream, $key): void {
                $platform = $sf->platforms->add($stream->uuid, ['type' => PlatformType::CUSTOM_1, 'server' => 'rtmp://example.com/live', 'key' => 'sdk-test-key']);
                self::assertFalse($sf->platforms->disable($stream->uuid, $platform->uuid)->enabled);
                self::assertTrue($sf->platforms->enable($stream->uuid, $platform->uuid)->enabled);
                self::assertSame('rtmp://example.com/app', $sf->platforms->setDestination($stream->uuid, $platform->uuid, 'rtmp://example.com/app', 'sdk-test-key-2')->server);
                if (\in_array(Scope::PLATFORMS_READ, $key->scopes, true)) {
                    self::assertContains($platform->uuid, array_map(static fn($p) => $p->uuid, $sf->platforms->list($stream->uuid)));
                }
                $sf->platforms->delete($stream->uuid, $platform->uuid);
            });

            self::withScope(Scope::ADS_WRITE, static function () use ($sf, $stream, $key): void {
                $ad = $sf->ads->create($stream->uuid, ['title' => 'SDK test ad', 'advertiser' => 'ООО «Тест»', 'erid' => 'SDKTEST']);
                self::assertNull($sf->ads->update($stream->uuid, $ad->uuid, ['erid' => null])->erid);
                if (\in_array(Scope::ADS_READ, $key->scopes, true)) {
                    self::assertNull($sf->overlay->get($stream->uuid)->adUuid);
                }
                $sf->ads->delete($stream->uuid, $ad->uuid);
            });

            self::withScope(Scope::COMMENTS_READ, static function () use ($sf, $stream): void {
                self::assertSame([], $sf->comments->list($stream->uuid));
                self::assertSame(0, $sf->comments->counts($stream->uuid)->total);
                self::assertSame([], $sf->comments->listDeleted($stream->uuid));
            });

            self::withScope(Scope::STUDIO_WRITE, static function () use ($sf, $stream, $key): void {
                $invite = null;
                try {
                    $created = $sf->studio->createInvite($stream->uuid, label: 'SDK test', expiresInHours: 1);
                    $invite = $created->invite;
                    self::assertStringContainsString('/join/', $created->url);
                    if (\in_array(Scope::STUDIO_READ, $key->scopes, true)) {
                        $sf->studio->get($stream->uuid);
                    }
                } catch (ApiException $error) {
                    // A region without guests, or without its room server (a local stack without LiveKit): nothing more to check.
                    if (!\in_array($error->getErrorCode(), [ErrorCode::STUDIO_UNAVAILABLE, ErrorCode::STUDIO_SERVER_UNAVAILABLE], true)) {
                        throw $error;
                    }
                } finally {
                    if (null !== $invite) {
                        $sf->studio->revokeInvite($stream->uuid, $invite->uuid);
                    }
                }
            });
        } finally {
            $sf->streams->delete($stream->uuid);
        }
    }

    /**
     * Runs `$check` if the key has `$scope`; with plan_limit (the tariff lacks
     * it) it passes as skipped, and says so: it was not checked.
     */
    private static function withScope(string $scope, \Closure $check): void
    {
        if (!\in_array($scope, self::key()->scopes, true)) {
            return;
        }
        try {
            $check();
        } catch (PermissionException $error) {
            if (ErrorCode::PLAN_LIMIT !== $error->getErrorCode()) {
                throw $error;
            }
            fwrite(STDERR, "Not checked ({$scope}), the account's tariff: {$error->getMessage()}\n");
        }
    }

    private static function sf(): StreamFarm
    {
        return self::$sf ?? throw new \LogicException('No client');
    }

    private static function key(): ApiKeyInfo
    {
        return self::$key ?? throw new \LogicException('No key');
    }
}
