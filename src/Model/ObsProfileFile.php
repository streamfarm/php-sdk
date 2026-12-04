<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A file of a ready-made OBS profile.
 *
 * The API document's `ObsProfileFiles.files[]`.
 */
final class ObsProfileFile extends Model
{
    /** Имя файла. */
    public readonly string $name;

    /** Содержимое, текст UTF-8. */
    public readonly string $content;

    protected function hydrate(array $data): void
    {
        $this->name = self::string($data, 'name');
        $this->content = self::string($data, 'content');
    }
}
