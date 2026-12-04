<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A stream: its settings, whether it is live, its limits and figures.
 *
 * The API document's `Stream`.
 */
final class Stream extends Model
{
    public readonly string $uuid;

    /** Название. */
    public readonly string $name;

    /** Описание. */
    public readonly string $description;

    /**
     * Категория. Values: `music`, `gaming`, `sports`, `news_and_politics`, `education`, `entertainment`,
     * `comedy`, `howto_and_style`, `science_and_technology`, `travel_and_events`, `people_and_blogs`, `fashion`,
     * `pets_and_animals`, `autos_and_vehicles`, `film_and_animation`, `nonprofits_and_activism`, `other`.
     */
    public readonly ?string $category;

    /** Регион. */
    public readonly ?RegionRef $region;

    /** Собирает ли комментарии с площадок. */
    public readonly bool $enableComments;

    /** Для детей. */
    public readonly bool $madeForKids;

    /**
     * «Реклама от спонсоров»: владелец подтверждает, что платная реклама в эфире соответствует правилам и
     * закону. Без неё рекламу в кадр не вывести (`paid_promotion_off`).
     */
    public readonly bool $hasPaidPromotion;

    /** Перекодируется ли поток (иначе уходит на площадки как есть): идущий эфир, иначе последний. */
    public readonly bool $transcoding;

    /**
     * «Реклама в этой трансляции»: перекодировать её эфиры ради рекламы с ERID и оверлея, когда есть опция
     * «Реклама» и место в регионе; со следующего эфира. Что на деле — `transcoding`.
     */
    public readonly bool $transcodeRequested;

    /** Пишется ли запись для перемотки. */
    public readonly bool $dvr;

    /**
     * Заморожена: в аккаунте больше трансляций, чем позволяет тариф, и эфир в неё не начнётся (`stream_frozen`).
     * `POST /streams/{streamId}/activate` сделает её активной вместо другой.
     */
    public readonly bool $frozen;

    /**
     * Заблокирована администрацией StreamFarm: эфир в неё не начнётся, идущий прерывается. Снять блокировку можно
     * только через поддержку.
     */
    public readonly bool $blocked;

    /** Энкодер сейчас передаёт поток. */
    public readonly bool $live;

    /**
     * Как энкодер передаёт текущий эфир: `rtmp` — по RTMP или SRT (OBS, vMix, Larix), `webrtc` — по WebRTC с
     * WHIP (эфир из браузера в студии StreamFarm, OBS 30+ с сервисом WHIP, FFmpeg); `null` — эфира нет. Values:
     * `rtmp`, `webrtc`.
     */
    public readonly ?string $source;

    /** Когда создана. */
    public readonly ?\DateTimeImmutable $createdAt;

    /** Первый эфир. */
    public readonly ?\DateTimeImmutable $firstLiveAt;

    /** Последний момент в эфире. */
    public readonly ?\DateTimeImmutable $lastLiveAt;

    /** Сессия эфира, лимит длительности и отказы по лимитам аккаунта. */
    public readonly StreamSession $session;

    /** Показатели текущего эфира. */
    public readonly StreamStats $stats;

    /**
     * Что передаёт энкодер, по отчёту сервера во время эфира. Трансляция без перекодирования уходит на площадки и в
     * плеер как есть, так по этим полям можно проверить настройки энкодера: H.264 и AAC, ключевой кадр раз в 2 с, до
     * 1080p и 60 к/с. `null` — энкодер выключен или сервер ещё не прислал отчёт (первые секунды эфира).
     */
    public readonly ?StreamInput $input;

    /** Страница плеера StreamFarm. */
    public readonly string $playerUrl;

    /**
     * Плеер без страницы вокруг: видео на весь фрейм, для `<iframe>` на вашем сайте. В эфире и на заставке ведёт
     * себя так же, как страница плеера.
     */
    public readonly string $embedUrl;

    /**
     * Готовый HTML-код плеера для сайта: `<iframe>` 640×360 с автозапуском и полноэкранным режимом. Размер можно
     * поменять.
     */
    public readonly string $embedCode;

    /** HLS-плейлист трансляции. */
    public readonly ?string $hlsUrl;

    protected function hydrate(array $data): void
    {
        $this->uuid = self::string($data, 'uuid');
        $this->name = self::string($data, 'name');
        $this->description = self::string($data, 'description');
        $this->category = self::stringOrNull($data, 'category');
        $this->region = self::modelOrNull($data, 'region', RegionRef::class);
        $this->enableComments = self::bool($data, 'enableComments');
        $this->madeForKids = self::bool($data, 'madeForKids');
        $this->hasPaidPromotion = self::bool($data, 'hasPaidPromotion');
        $this->transcoding = self::bool($data, 'transcoding');
        $this->transcodeRequested = self::bool($data, 'transcodeRequested');
        $this->dvr = self::bool($data, 'dvr');
        $this->frozen = self::bool($data, 'frozen');
        $this->blocked = self::bool($data, 'blocked');
        $this->live = self::bool($data, 'live');
        $this->source = self::stringOrNull($data, 'source');
        $this->createdAt = self::dateOrNull($data, 'createdAt');
        $this->firstLiveAt = self::dateOrNull($data, 'firstLiveAt');
        $this->lastLiveAt = self::dateOrNull($data, 'lastLiveAt');
        $this->session = self::model($data, 'session', StreamSession::class);
        $this->stats = self::model($data, 'stats', StreamStats::class);
        $this->input = self::modelOrNull($data, 'input', StreamInput::class);
        $this->playerUrl = self::string($data, 'playerUrl');
        $this->embedUrl = self::string($data, 'embedUrl');
        $this->embedCode = self::string($data, 'embedCode');
        $this->hlsUrl = self::stringOrNull($data, 'hlsUrl');
    }
}
