<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use StreamFarm\Exception\UnexpectedResponseException;
use StreamFarm\Model;

/**
 * The models against the document's schemas: the same fields, each as
 * nullable as the document says, of a matching type. A field the API adds
 * fails here until its model has it.
 */
final class ModelsTest extends TestCase
{
    /** Each model and where its object is in the document. */
    private const MODELS = [
        Model\ApiKeyInfo::class => ['KeyInfo', 'key'],
        Model\Region::class => ['Region'],
        Model\Connection::class => ['Connection'],
        Model\Stream::class => ['Stream'],
        Model\RegionRef::class => ['Stream', 'region'],
        Model\StreamSession::class => ['Stream', 'session'],
        Model\PublishRefused::class => ['Stream', 'session', 'publishRefused'],
        Model\LimitStopped::class => ['Stream', 'session', 'limitStopped'],
        Model\StreamStats::class => ['Stream', 'stats'],
        Model\StreamInput::class => ['Stream', 'input'],
        Model\StreamInputVideo::class => ['Stream', 'input', 'video'],
        Model\StreamInputAudio::class => ['Stream', 'input', 'audio'],
        Model\Credentials::class => ['Credentials'],
        Model\RtmpCredentials::class => ['Credentials', 'rtmp'],
        Model\WhipCredentials::class => ['Credentials', 'whip'],
        Model\ObsProfile::class => ['ObsProfile'],
        Model\ObsProfileFiles::class => ['ObsProfileFiles'],
        Model\ObsProfileFile::class => ['ObsProfileFiles', 'files[]'],
        Model\Platform::class => ['Platform'],
        Model\PlatformStats::class => ['Platform', 'stats'],
        Model\Ad::class => ['Ad'],
        Model\Overlay::class => ['Overlay'],
        Model\Comment::class => ['Comment'],
        Model\CommentPlatform::class => ['Comment', 'platform'],
        Model\CommentFragment::class => ['Comment', 'fragments[]'],
        Model\DeletedComment::class => ['DeletedComment'],
        Model\CommentCounts::class => ['CommentCounts'],
        Model\PlatformCommentCount::class => ['CommentCounts', 'platforms[]'],
        Model\Studio::class => ['Studio'],
        Model\StudioParticipant::class => ['StudioParticipant'],
        Model\StudioInvite::class => ['StudioInvite'],
        Model\RoomToken::class => ['RoomToken'],
        Model\Stats::class => ['Stats'],
        Model\StatsTotals::class => ['Stats', 'totals'],
        Model\StatsPeak::class => ['Stats', 'totals', 'peak'],
        Model\StreamRef::class => ['Broadcast', 'stream'],
        Model\StatsPrevious::class => ['Stats', 'previous'],
        Model\StatsBucket::class => ['Stats', 'buckets[]'],
        Model\StatsBucketStream::class => ['Stats', 'buckets[]', 'streams[]'],
        Model\StatsPlatform::class => ['Stats', 'platforms[]'],
        Model\StatsStream::class => ['Stats', 'streams[]'],
        Model\Broadcast::class => ['Broadcast'],
        Model\BroadcastPlatform::class => ['Broadcast', 'platforms[]'],
        Model\Plan::class => ['Plan'],
        Model\PlanAddon::class => ['Plan', 'addons[]'],
        Model\PlanLimits::class => ['Plan', 'limits'],
        Model\PlanUsage::class => ['Plan', 'usage'],
        Model\PlanOffer::class => ['Plan', 'offers[]'],
        Model\Payment::class => ['Payment'],
        Model\Pagination::class => ['Pagination'],
    ];

    /** Fields a model takes as nullable though the document says otherwise: an API before them leaves them out. */
    private const LENIENT = [Model\Comment::class => ['receivedAt']];

    /**
     * @return iterable<string, array{class-string<Model\Model>, list<string>}>
     */
    public static function models(): iterable
    {
        foreach (self::MODELS as $class => $path) {
            yield $class => [$class, $path];
        }
    }

    public function testEveryModelIsChecked(): void
    {
        $files = glob(__DIR__ . '/../../src/Model/*.php') ?: [];
        $classes = array_map(static fn(string $file): string => 'StreamFarm\\Model\\' . basename($file, '.php'), $files);
        $notApiObjects = [Model\Model::class, Model\Page::class, Model\StudioInviteCreated::class];
        $unchecked = array_values(array_diff($classes, array_keys(self::MODELS), $notApiObjects));
        self::assertSame([], $unchecked);
    }

    /**
     * @param class-string<Model\Model> $class
     * @param list<string>              $path
     */
    #[DataProvider('models')]
    public function testMatchesItsSchema(string $class, array $path): void
    {
        $schema = self::schemaAt($path);
        /** @var array<string, array<string, mixed>> $properties */
        $properties = $schema['properties'] ?? [];
        /** @var list<string> $required */
        $required = $schema['required'] ?? [];

        $fields = [];
        foreach ((new \ReflectionClass($class))->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $fields[$property->getName()] = $property;
        }
        self::assertSame(array_keys($properties), array_keys($fields), 'the fields, in the document\'s order');

        foreach ($properties as $name => $property) {
            $resolved = self::resolve($property);
            $type = $fields[$name]->getType();
            self::assertInstanceOf(\ReflectionNamedType::class, $type);
            $nullable = (bool) ($property['nullable'] ?? $resolved['nullable'] ?? false) || !\in_array($name, $required, true)
                || \in_array($name, self::LENIENT[$class] ?? [], true);
            self::assertSame($nullable, $type->allowsNull(), "$name: nullable");
            $expected = self::phpType($resolved);
            if ('object' === $expected) {
                self::assertTrue(is_subclass_of($type->getName(), Model\Model::class), "$name: a model");
            } else {
                self::assertSame($expected, $type->getName(), "$name: type");
            }
        }
    }

    public function testKeepsWhatTheApiSentAndFieldsItDoesNotKnow(): void
    {
        $data = ['uuid' => 'u', 'deletedAt' => '2026-11-30T10:00:00.123Z', 'somethingNew' => ['x' => 1]];
        $deleted = new Model\DeletedComment($data);
        self::assertSame($data, $deleted->toArray());
        self::assertSame($data, $deleted->jsonSerialize());
        self::assertSame('2026-11-30T10:00:00.123+00:00', $deleted->deletedAt->format('Y-m-d\TH:i:s.vP'));
    }

    public function testRefusesAnAnswerWithoutAFieldOrOfAnotherType(): void
    {
        try {
            new Model\DeletedComment(['uuid' => 'u']);
            self::fail('no deletedAt');
        } catch (UnexpectedResponseException $error) {
            self::assertSame('StreamFarm\Model\DeletedComment: the answer has no deletedAt', $error->getMessage());
        }
        $this->expectExceptionMessage('StreamFarm\Model\Pagination: page is not an integer but string');
        new Model\Pagination(['page' => '1', 'size' => 20, 'total' => 0, 'pages' => 0]);
    }

    public function testTakesAWholeNumberForAnIntegerAndAnIntegerForANumber(): void
    {
        $pagination = new Model\Pagination(['page' => 1.0, 'size' => 20, 'total' => 0, 'pages' => 0]);
        self::assertSame(1, $pagination->page);
        $stats = new Model\PlatformStats(['bitrateKbps' => 3000, 'fps' => 30, 'resolution' => null, 'viewers' => null]);
        self::assertSame(3000.0, $stats->bitrateKbps);
    }

    public function testReadsAnInputWithoutAudioOrAKeyframeIntervalYet(): void
    {
        $input = new Model\StreamInput([
            'video' => ['codec' => 'h264', 'width' => 1280, 'height' => 720, 'fps' => 30, 'bitrateKbps' => 2500, 'keyframeIntervalSec' => null],
            'audio' => null,
        ]);
        self::assertNotNull($input->video);
        self::assertNull($input->video->keyframeIntervalSec);
        self::assertSame(30.0, $input->video->fps);
        self::assertNull($input->audio);
        $video = new Model\StreamInputVideo(['codec' => 'h264', 'width' => 1280, 'height' => 720, 'fps' => 30, 'bitrateKbps' => 2500, 'keyframeIntervalSec' => 8]);
        self::assertSame(8.0, $video->keyframeIntervalSec);
    }

    public function testReadsACommentOfAnApiWithoutReceivedAt(): void
    {
        $comment = new Model\Comment([
            'uuid' => 'c', 'platform' => ['uuid' => null, 'type' => 'twitch'], 'author' => null, 'authorId' => null, 'avatar' => null,
            'message' => 'hi', 'fragments' => null, 'publishedAt' => '2026-11-30T10:00:00Z', 'isOwner' => false, 'isModerator' => false,
            'isSponsor' => false, 'deletedAt' => null,
        ]);
        self::assertNull($comment->receivedAt);
    }

    /**
     * @param list<string> $path
     *
     * @return array<string, mixed>
     */
    private static function schemaAt(array $path): array
    {
        $schema = self::digObject(self::spec(), 'components', 'schemas', array_shift($path) ?? '');
        foreach ($path as $step) {
            $list = str_ends_with($step, '[]');
            $schema = self::resolve(self::dig($schema, 'properties', rtrim($step, '[]')));
            if ($list) {
                $schema = self::resolve(self::dig($schema, 'items'));
            }
        }

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    private static function resolve(mixed $schema): array
    {
        $ref = self::dig($schema, '$ref');
        if (\is_string($ref)) {
            return self::digObject(self::spec(), 'components', 'schemas', basename($ref));
        }
        \assert(\is_array($schema));

        /** @var array<string, mixed> $schema */
        return $schema;
    }

    /**
     * @param array<string, mixed> $schema
     */
    private static function phpType(array $schema): string
    {
        return match ($schema['type'] ?? null) {
            'object' => 'object',
            'array' => 'array',
            'integer' => 'int',
            'number' => 'float',
            'boolean' => 'bool',
            'string' => 'date-time' === ($schema['format'] ?? null) ? \DateTimeImmutable::class : 'string',
            default => 'unknown',
        };
    }
}
