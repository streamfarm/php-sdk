<?php

declare(strict_types=1);

namespace StreamFarm\Model;

use StreamFarm\Exception\UnexpectedResponseException;

/**
 * An object of the API's answers. Its fields are typed, read-only
 * properties; toArray() gives the answer as the API sent it, fields this
 * version of the SDK doesn't know yet included.
 */
abstract class Model implements \JsonSerializable
{
    /** @var array<string, mixed> */
    private array $raw;

    /**
     * @param array<string, mixed> $data an object of the API's answer, decoded as an array
     *
     * @throws UnexpectedResponseException a field is missing or of another type
     */
    final public function __construct(array $data)
    {
        $this->raw = $data;
        $this->hydrate($data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): static
    {
        return new static($data);
    }

    /**
     * The object as the API sent it.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->raw;
    }

    /**
     * @param array<string, mixed> $data
     */
    abstract protected function hydrate(array $data): void;

    /**
     * @param array<string, mixed> $data
     */
    protected static function string(array $data, string $key): string
    {
        $value = self::required($data, $key);
        if (!\is_string($value)) {
            throw self::wrongType($key, 'a string', $value);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function stringOrNull(array $data, string $key): ?string
    {
        return null === ($data[$key] ?? null) ? null : self::string($data, $key);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function int(array $data, string $key): int
    {
        $value = self::required($data, $key);
        if (\is_int($value)) {
            return $value;
        }
        if (\is_float($value) && floor($value) === $value) {
            return (int) $value;
        }
        throw self::wrongType($key, 'an integer', $value);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function intOrNull(array $data, string $key): ?int
    {
        return null === ($data[$key] ?? null) ? null : self::int($data, $key);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function float(array $data, string $key): float
    {
        $value = self::required($data, $key);
        if (\is_int($value) || \is_float($value)) {
            return (float) $value;
        }
        throw self::wrongType($key, 'a number', $value);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function floatOrNull(array $data, string $key): ?float
    {
        return null === ($data[$key] ?? null) ? null : self::float($data, $key);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function bool(array $data, string $key): bool
    {
        $value = self::required($data, $key);
        if (!\is_bool($value)) {
            throw self::wrongType($key, 'a boolean', $value);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function date(array $data, string $key): \DateTimeImmutable
    {
        $value = self::string($data, $key);
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw self::wrongType($key, 'an ISO 8601 time', $value);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    protected static function dateOrNull(array $data, string $key): ?\DateTimeImmutable
    {
        return null === ($data[$key] ?? null) ? null : self::date($data, $key);
    }

    /**
     * @template T of Model
     *
     * @param array<string, mixed> $data
     * @param class-string<T>      $class
     *
     * @return T
     */
    protected static function model(array $data, string $key, string $class): Model
    {
        $value = self::required($data, $key);
        if (!\is_array($value)) {
            throw self::wrongType($key, 'an object', $value);
        }

        /** @var array<string, mixed> $value */
        return new $class($value);
    }

    /**
     * @template T of Model
     *
     * @param array<string, mixed> $data
     * @param class-string<T>      $class
     *
     * @return T|null
     */
    protected static function modelOrNull(array $data, string $key, string $class): ?Model
    {
        return null === ($data[$key] ?? null) ? null : self::model($data, $key, $class);
    }

    /**
     * @template T of Model
     *
     * @param array<string, mixed> $data
     * @param class-string<T>      $class
     *
     * @return list<T>
     */
    protected static function models(array $data, string $key, string $class): array
    {
        $value = self::required($data, $key);
        if (!\is_array($value) || !array_is_list($value)) {
            throw self::wrongType($key, 'a list', $value);
        }

        return self::listOf($value, $class);
    }

    /**
     * @template T of Model
     *
     * @param array<string, mixed> $data
     * @param class-string<T>      $class
     *
     * @return list<T>|null
     */
    protected static function modelsOrNull(array $data, string $key, string $class): ?array
    {
        return null === ($data[$key] ?? null) ? null : self::models($data, $key, $class);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<string>
     */
    protected static function strings(array $data, string $key): array
    {
        $value = self::required($data, $key);
        if (!\is_array($value) || !array_is_list($value)) {
            throw self::wrongType($key, 'a list', $value);
        }
        foreach ($value as $item) {
            if (!\is_string($item)) {
                throw self::wrongType($key, 'a list of strings', $value);
            }
        }

        /** @var list<string> $value */
        return $value;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<string>|null
     */
    protected static function stringsOrNull(array $data, string $key): ?array
    {
        return null === ($data[$key] ?? null) ? null : self::strings($data, $key);
    }

    /**
     * Objects of a list, as models.
     *
     * @template T of Model
     *
     * @param list<mixed>     $items
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    public static function listOf(array $items, string $class): array
    {
        $models = [];
        foreach ($items as $item) {
            if (!\is_array($item)) {
                throw new UnexpectedResponseException(\sprintf('%s: a list item is not an object', $class));
            }
            /** @var array<string, mixed> $item */
            $models[] = new $class($item);
        }

        return $models;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function required(array $data, string $key): mixed
    {
        if (!\array_key_exists($key, $data) || null === $data[$key]) {
            throw new UnexpectedResponseException(\sprintf('%s: the answer has no %s', static::class, $key));
        }

        return $data[$key];
    }

    private static function wrongType(string $key, string $expected, mixed $value): UnexpectedResponseException
    {
        return new UnexpectedResponseException(\sprintf('%s: %s is not %s but %s', static::class, $key, $expected, get_debug_type($value)));
    }
}
