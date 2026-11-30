<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * An invitation of a guest to the studio.
 *
 * The API document's `StudioInvite`.
 */
final class StudioInvite extends Model
{
    public readonly string $uuid;

    /** Для кого ссылка; может быть пустой. */
    public readonly string $label;

    /** Сколько человек могут войти по ссылке: 1 — личная. */
    public readonly int $maxUses;

    /** Сколько уже вошли. */
    public readonly int $usedCount;

    /** По ссылке ещё можно войти: она не отозвана, не истекла и не израсходована. */
    public readonly bool $open;

    /** До какого момента действует. */
    public readonly \DateTimeImmutable $expiresAt;

    /** Когда отозвана; `null` — не отзывалась. */
    public readonly ?\DateTimeImmutable $revokedAt;

    /** Когда создана. */
    public readonly \DateTimeImmutable $createdAt;

    /**
     * Ссылка для гостя, пока по ней можно войти (`open`); `null` — отозвана, истекла или израсходована. Ещё
     * `null` у ссылки, которую сервер больше не может составить (сменился его секрет): войти по ней можно, но
     * показать её нельзя. И `null` для ключа без `studio:write`: по ссылке входят в комнату.
     */
    public readonly ?string $url;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->label = self::string($data, 'label');
        $this->maxUses = self::int($data, 'maxUses');
        $this->usedCount = self::int($data, 'usedCount');
        $this->open = self::bool($data, 'open');
        $this->expiresAt = self::date($data, 'expiresAt');
        $this->revokedAt = self::dateOrNull($data, 'revokedAt');
        $this->createdAt = self::date($data, 'createdAt');
        $this->url = self::stringOrNull($data, 'url');
    }
}
