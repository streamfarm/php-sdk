<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * A tariff or add-on on sale.
 *
 * The API document's `Plan.offers[]`.
 */
final class PlanOffer extends Model
{
    /** `free`, `pro`, `proplus`, `ads`, `studio`. */
    public readonly string $code;

    /** `plan` — тариф, `addon` — опция к платному тарифу (Pro, Pro+). Values: `plan`, `addon`. */
    public readonly string $kind;

    /** Название. */
    public readonly string $name;

    /** Цена за период, копеек. */
    public readonly int $priceKopecks;

    /** Период оплаты, месяцев. */
    public readonly int $periodMonths;

    /** Лимиты тарифа; `null` у опции — она лимитов не меняет. */
    public readonly ?PlanLimits $limits;

    /** Даёт транскодирование: одна опция — один эфир одновременно. */
    public readonly bool $transcoding;

    /** Даёт рекламу с ERID. */
    public readonly bool $ads;

    /** Даёт показ рекламы поверх эфира. */
    public readonly bool $overlay;

    /** Даёт гостей в студии. */
    public readonly bool $studioGuests;

    /** Даёт единый чат. */
    public readonly bool $chat;

    /**
     * У опции — сколько ещё можно купить: регионы держат столько транскодирований и комнат с гостями; `null` у
     * тарифа.
     */
    public readonly ?int $seatsLeft;

    protected function hydrate(array $data): void
    {
        $this->code = self::string($data, 'code');
        $this->kind = self::string($data, 'kind');
        $this->name = self::string($data, 'name');
        $this->priceKopecks = self::int($data, 'priceKopecks');
        $this->periodMonths = self::int($data, 'periodMonths');
        $this->limits = self::modelOrNull($data, 'limits', PlanLimits::class);
        $this->transcoding = self::bool($data, 'transcoding');
        $this->ads = self::bool($data, 'ads');
        $this->overlay = self::bool($data, 'overlay');
        $this->studioGuests = self::bool($data, 'studioGuests');
        $this->chat = self::bool($data, 'chat');
        $this->seatsLeft = self::intOrNull($data, 'seatsLeft');
    }
}
