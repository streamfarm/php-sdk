<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The key the client works with.
 *
 * The API document's `KeyInfo.key`.
 */
final class ApiKeyInfo extends Model
{
    /** Название ключа. */
    public readonly string $name;

    /** Начало ключа, `sf_<keyId>`. */
    public readonly string $prefix;

    /**
     * Права ключа.
     * @var list<string>
     */
    public readonly array $scopes;

    /**
     * Трансляции, к которым ограничен ключ; `null` — все, в том числе новые.
     * @var list<string>|null
     */
    public readonly ?array $streamUuids;

    /** Когда ключ истекает; `null` — бессрочный. */
    public readonly ?\DateTimeImmutable $expiresAt;

    protected function hydrate(array $data): void
    {
        $this->name = self::string($data, 'name');
        $this->prefix = self::string($data, 'prefix');
        $this->scopes = self::strings($data, 'scopes');
        $this->streamUuids = self::stringsOrNull($data, 'streamUuids');
        $this->expiresAt = self::dateOrNull($data, 'expiresAt');
    }
}
