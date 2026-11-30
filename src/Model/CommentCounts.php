<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * How many comments a stream's chat has.
 *
 * The API document's `CommentCounts`.
 */
final class CommentCounts extends Model
{
    /** Комментариев всего. */
    public readonly int $total;

    /**
     * По видам площадок; виды без комментариев не попадают.
     * @var list<PlatformCommentCount>
     */
    public readonly array $platforms;

    protected function hydrate(array $data): void
    {
        $this->total = self::int($data, 'total');
        $this->platforms = self::models($data, 'platforms', PlatformCommentCount::class);
    }
}
