<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Exception\InvalidArgumentException;
use StreamFarm\Exception\UnexpectedResponseException;
use StreamFarm\Http\Transport;
use StreamFarm\Model\Model;
use StreamFarm\Model\Page;
use StreamFarm\Model\Pagination;

/**
 * A part of the API: its methods share the client's transport.
 *
 * @internal
 */
abstract class Resource
{
    public function __construct(protected readonly Transport $transport) {}

    /**
     * The answer's `item`, as a model.
     *
     * @template T of Model
     *
     * @param class-string<T>           $class
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $body
     *
     * @return T
     */
    protected function item(string $class, string $method, string $path, array $query = [], ?array $body = null): Model
    {
        $answer = $this->transport->request($method, $path, $query, $body) ?? [];
        if (!\is_array($answer['item'] ?? null)) {
            throw new UnexpectedResponseException(\sprintf('The answer has no item (%s %s)', $method, $path));
        }

        /** @var array<string, mixed> $item */
        $item = $answer['item'];

        return new $class($item);
    }

    /**
     * The answer's `items`, as models.
     *
     * @template T of Model
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $query
     *
     * @return list<T>
     */
    protected function items(string $class, string $method, string $path, array $query = []): array
    {
        $answer = $this->transport->request($method, $path, $query) ?? [];
        $items = $answer['items'] ?? null;
        if (!\is_array($items) || !array_is_list($items)) {
            throw new UnexpectedResponseException(\sprintf('The answer has no items (%s %s)', $method, $path));
        }

        return Model::listOf($items, $class);
    }

    /**
     * A page of a list: `items` and `pagination`.
     *
     * @template T of Model
     *
     * @param class-string<T>      $class
     * @param array<string, mixed> $query
     *
     * @return Page<T>
     */
    protected function page(string $class, string $path, array $query): Page
    {
        $answer = $this->transport->request('GET', $path, $query) ?? [];
        $items = $answer['items'] ?? null;
        if (!\is_array($items) || !array_is_list($items) || !\is_array($answer['pagination'] ?? null)) {
            throw new UnexpectedResponseException(\sprintf('The answer is not a page (GET %s)', $path));
        }
        /** @var array<string, mixed> $pagination */
        $pagination = $answer['pagination'];

        return new Page(Model::listOf($items, $class), new Pagination($pagination));
    }

    /**
     * Every item of a paged list, page by page. The lists are newest first,
     * so an object made while they are read moves the rest one place down:
     * an item met twice is given once.
     *
     * @template T of Model
     *
     * @param \Closure(int): Page<T> $fetchPage
     *
     * @return \Generator<int, T>
     */
    protected static function paginate(\Closure $fetchPage): \Generator
    {
        $seen = [];
        for ($page = 1; ; ++$page) {
            $result = $fetchPage($page);
            foreach ($result->items as $item) {
                $uuid = $item->toArray()['uuid'] ?? null;
                if (\is_string($uuid)) {
                    if (isset($seen[$uuid])) {
                        continue;
                    }
                    $seen[$uuid] = true;
                }
                yield $item;
            }
            if ([] === $result->items || $page >= $result->pagination->pages) {
                return;
            }
        }
    }

    /**
     * A path segment from an id: required, and encoded (a studio participant's
     * identity is free text). `.` and `..` are refused: HTTP clients resolve
     * them, so `ads->delete($streamId, '..')` would become a DELETE of the stream.
     */
    protected static function segment(string $value, string $name): string
    {
        if ('' === $value) {
            throw new InvalidArgumentException(\sprintf('%s is required', $name));
        }
        if ('.' === $value || '..' === $value) {
            throw new InvalidArgumentException(\sprintf('%s can\'t be "%s"', $name, $value));
        }

        return rawurlencode($value);
    }
}
