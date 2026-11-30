<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A page of a list: its items and where it is among the pages. Iterate it
 * as the items: `foreach ($sf->streams->list() as $stream)`.
 *
 * @template T of Model
 *
 * @implements \IteratorAggregate<int, T>
 */
final class Page implements \IteratorAggregate, \Countable
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly Pagination $pagination,
    ) {}

    /** Whether more pages follow this one. */
    public function hasMore(): bool
    {
        return $this->pagination->page < $this->pagination->pages;
    }

    /**
     * @return \ArrayIterator<int, T>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }
}
