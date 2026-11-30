<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * An ad of a stream.
 *
 * The API document's `Ad`.
 */
final class Ad extends Model
{
    public readonly string $uuid;

    /** Первая строка оверлея. */
    public readonly string $title;

    /** Рекламодатель. */
    public readonly ?string $advertiser;

    /** Токен ERID. */
    public readonly ?string $erid;

    /** Показывается в оверлее сейчас. */
    public readonly bool $onAir;

    /** До какого момента показывается. */
    public readonly ?\DateTimeImmutable $shownUntil;

    /** Сколько секунд показывать по умолчанию. */
    public readonly int $defaultDurationSec;

    /** Когда добавлена. */
    public readonly ?\DateTimeImmutable $createdAt;

    /** Когда изменена. */
    public readonly ?\DateTimeImmutable $updatedAt;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->title = self::string($data, 'title');
        $this->advertiser = self::stringOrNull($data, 'advertiser');
        $this->erid = self::stringOrNull($data, 'erid');
        $this->onAir = self::bool($data, 'onAir');
        $this->shownUntil = self::dateOrNull($data, 'shownUntil');
        $this->defaultDurationSec = self::int($data, 'defaultDurationSec');
        $this->createdAt = self::dateOrNull($data, 'createdAt');
        $this->updatedAt = self::dateOrNull($data, 'updatedAt');
    }
}
