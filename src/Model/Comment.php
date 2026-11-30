<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A comment of the unified chat.
 *
 * The API document's `Comment`.
 */
final class Comment extends Model
{
    public readonly string $uuid;

    public readonly CommentPlatform $platform;

    /** Имя автора. */
    public readonly ?string $author;

    /** Id автора на площадке. */
    public readonly ?string $authorId;

    /** Аватар автора. */
    public readonly ?string $avatar;

    /** Текст. Смайлы площадки в нём записаны своими кодами. `null` у удалённого. */
    public readonly ?string $message;

    /**
     * Сообщение по частям, если в нём есть смайлы площадки (эмоуты Twitch, смайлы GoodGame и VK Видео Live,
     * стикеры VK): куски текста и картинки смайлов по порядку. `null` — всё сообщение в `message`. Обычные
     * эмодзи — часть текста.
     * @var list<CommentFragment>|null
     */
    public readonly ?array $fragments;

    /** Когда написан — время площадки. */
    public readonly ?\DateTimeImmutable $publishedAt;

    /**
     * Когда StreamFarm получил комментарий: в этом порядке его отдаёт курсор `after`. `null`, если API ещё без
     * курсора `after`.
     */
    public readonly ?\DateTimeImmutable $receivedAt;

    /** Написал владелец канала. */
    public readonly bool $isOwner;

    /** Написал модератор. */
    public readonly bool $isModerator;

    /** Написал спонсор или подписчик. */
    public readonly bool $isSponsor;

    /** Когда стример удалил комментарий; тогда `message` и `fragments` — `null`. */
    public readonly ?\DateTimeImmutable $deletedAt;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->platform = self::model($data, 'platform', CommentPlatform::class);
        $this->author = self::stringOrNull($data, 'author');
        $this->authorId = self::stringOrNull($data, 'authorId');
        $this->avatar = self::stringOrNull($data, 'avatar');
        $this->message = self::stringOrNull($data, 'message');
        $this->fragments = self::modelsOrNull($data, 'fragments', CommentFragment::class);
        $this->publishedAt = self::dateOrNull($data, 'publishedAt');
        $this->receivedAt = self::dateOrNull($data, 'receivedAt');
        $this->isOwner = self::bool($data, 'isOwner');
        $this->isModerator = self::bool($data, 'isModerator');
        $this->isSponsor = self::bool($data, 'isSponsor');
        $this->deletedAt = self::dateOrNull($data, 'deletedAt');
    }
}
