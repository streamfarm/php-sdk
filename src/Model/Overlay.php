<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The ad overlay of a live, transcoded stream.
 *
 * The API document's `Overlay`.
 */
final class Overlay extends Model
{
    /** Реклама в эфире; `null` — оверлей пуст. */
    public readonly ?string $adUuid;

    /** До какого момента показывается. */
    public readonly ?\DateTimeImmutable $shownUntil;

    /** Сколько секунд осталось. */
    public readonly ?int $remainingSec;

    protected function hydrate(array $data): void
    {
        $this->adUuid = self::stringOrNull($data, 'adUuid');
        $this->shownUntil = self::dateOrNull($data, 'shownUntil');
        $this->remainingSec = self::intOrNull($data, 'remainingSec');
    }
}
