<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A tier of the stream's ready-made OBS profile: what it sends and the
 * upload speed it needs, fitted to the account's tariff and the stream's
 * platforms.
 *
 * The API document's `ObsProfile`.
 */
final class ObsProfile extends Model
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
    }
}
