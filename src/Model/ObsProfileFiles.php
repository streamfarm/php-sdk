<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A tier's ready-made OBS profile with its files: put them in a folder
 * named `folder` and import that folder in OBS («Профиль» →
 * «Импортировать профиль»).
 *
 * The API document's `ObsProfileFiles`.
 */
final class ObsProfileFiles extends Model
{
    /** Ступень по скорости отдачи интернета: `slow` — медленный, `medium` — средний, `fast` — быстрый. */
    public readonly string $tier;

    /** Картинка: `horizontal` — горизонтальная, `vertical` — вертикальная для TikTok и Likee (холст 1080×1920). */
    public readonly string $orientation;

    /** Ширина картинки, пикселей. */
    public readonly int $width;

    /** Высота картинки, пикселей. */
    public readonly int $height;

    /** Кадров в секунду. */
    public readonly int $fps;

    /** Битрейт видео, кбит/с, постоянный (CBR). */
    public readonly int $videoKbps;

    /** Битрейт звука AAC, кбит/с (48 кГц, стерео). */
    public readonly int $audioKbps;

    /** Ключевой кадр раз в столько секунд. */
    public readonly int $keyframeSeconds;

    /** Какая скорость отдачи интернета нужна ступени, Мбит/с, с запасом. */
    public readonly int $uploadMbps;

    /** Кодировщик видео в профиле: `x264` — процессор, `nvidia`, `amd`, `intel` — видеокарта, `apple` — Mac. */
    public readonly string $encoder;

    /** В `service.json` лежит ключ трансляции. */
    public readonly bool $withKey;

    /** Имя папки для файлов: OBS называет профиль по ней. Без символов, которые не принимает Windows. */
    public readonly string $folder;

    /**
     * Файлы профиля: `basic.ini`, `streamEncoder.json`, `service.json`. Положите их в папку `folder` и импортируйте её в OBS.
     * @var list<ObsProfileFile>
     */
    public readonly array $files;

    protected function hydrate(array $data): void
    {
        $this->tier = self::string($data, 'tier');
        $this->orientation = self::string($data, 'orientation');
        $this->width = self::int($data, 'width');
        $this->height = self::int($data, 'height');
        $this->fps = self::int($data, 'fps');
        $this->videoKbps = self::int($data, 'videoKbps');
        $this->audioKbps = self::int($data, 'audioKbps');
        $this->keyframeSeconds = self::int($data, 'keyframeSeconds');
        $this->uploadMbps = self::int($data, 'uploadMbps');
        $this->encoder = self::string($data, 'encoder');
        $this->withKey = self::bool($data, 'withKey');
        $this->folder = self::string($data, 'folder');
        $this->files = self::models($data, 'files', ObsProfileFile::class);
    }
}
