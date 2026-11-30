<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * Where a page is among the pages.
 *
 * The API document's `Pagination`.
 */
final class Pagination extends Model
{
    /** Номер страницы с 1. */
    public readonly int $page;

    /** Размер страницы. */
    public readonly int $size;

    /** Сколько всего. */
    public readonly int $total;

    /** Сколько страниц. */
    public readonly int $pages;

    protected function hydrate(array $data): void
    {
        $this->page = self::int($data, 'page');
        $this->size = self::int($data, 'size');
        $this->total = self::int($data, 'total');
        $this->pages = self::int($data, 'pages');
    }
}
