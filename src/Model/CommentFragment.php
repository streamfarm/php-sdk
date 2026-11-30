<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A piece of a comment: text or a platform's emote.
 *
 * The API document's `Comment.fragments[]`.
 */
final class CommentFragment extends Model
{
    /** `text` — кусок текста, `emote` — смайл. Values: `text`, `emote`. */
    public readonly string $type;

    /** Для `text`: текст. */
    public readonly ?string $text;

    /** Для `emote`: код смайла, как он записан в `message`. */
    public readonly ?string $name;

    /** Для `emote`: картинка смайла. */
    public readonly ?string $url;

    protected function hydrate(array $data): void
    {
        $this->type = self::string($data, 'type');
        $this->text = self::stringOrNull($data, 'text');
        $this->name = self::stringOrNull($data, 'name');
        $this->url = self::stringOrNull($data, 'url');
    }
}
