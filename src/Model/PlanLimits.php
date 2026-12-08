<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A tariff's limits.
 *
 * The API document's `Plan.limits`, `Plan.offers[].limits`.
 */
final class PlanLimits extends Model
{
    /** Трансляций в аккаунте; 0 — без лимита. */
    public readonly int $streams;

    /** Эфиров одновременно. */
    public readonly int $liveStreams;

    /** Включённых площадок у трансляции; 0 — все. */
    public readonly int $platformsPerStream;

    /** Битрейт энкодера, кбит/с. */
    public readonly int $inputKbps;

    /** Меньшая сторона картинки энкодера, пикселей: 720 — это 1280×720 и 720×1280. */
    public readonly int $inputHeight;

    /** Минут в эфире за календарный месяц (UTC); 0 — без лимита. */
    public readonly int $monthlyMinutes;

    /**
     * Лимит длительности эфира тарифа, минут, не больше лимита региона; 0 — без лимита тарифа; `null` — тарифы
     * не включены.
     */
    public readonly ?int $sessionMinutes;

    /** Можно ли перекодировать эфиры (с опцией «Реклама»). */
    public readonly bool $transcoding;

    /** Сколько эфиров перекодировать одновременно; 0 — без лимита (если `transcoding`). */
    public readonly int $transcodes;

    /** Реклама с ERID. */
    public readonly bool $ads;

    /** Показ рекламы поверх эфира. */
    public readonly bool $overlay;

    /** Гости в студии. */
    public readonly bool $studioGuests;

    /** Единый чат: комментарии со всех площадок в одном месте, с модерацией (тарифы Pro и Pro+). */
    public readonly bool $chat;

    protected function hydrate(array $data): void
    {
        $this->streams = self::int($data, 'streams');
        $this->liveStreams = self::int($data, 'liveStreams');
        $this->platformsPerStream = self::int($data, 'platformsPerStream');
        $this->inputKbps = self::int($data, 'inputKbps');
        $this->inputHeight = self::int($data, 'inputHeight');
        $this->monthlyMinutes = self::int($data, 'monthlyMinutes');
        $this->sessionMinutes = self::intOrNull($data, 'sessionMinutes');
        $this->transcoding = self::bool($data, 'transcoding');
        $this->transcodes = self::int($data, 'transcodes');
        $this->ads = self::bool($data, 'ads');
        $this->overlay = self::bool($data, 'overlay');
        $this->studioGuests = self::bool($data, 'studioGuests');
        $this->chat = self::bool($data, 'chat');
    }
}
