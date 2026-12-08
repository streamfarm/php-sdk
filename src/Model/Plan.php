<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The account's tariff.
 *
 * The API document's `Plan`.
 */
final class Plan extends Model
{
    /** Включены ли тарифы. Пока нет — у всех одни лимиты, ничего не продаётся: `plan` — `null`, `offers` пуст. */
    public readonly bool $enabled;

    /** Можно ли сейчас оплатить тариф в кабинете. */
    public readonly bool $payments;

    /** Тариф аккаунта: `free` или `pro`; `null` — тарифы не включены. */
    public readonly ?string $plan;

    /**
     * Как получен текущий период: `payment` — оплачен, `grant` — выдан вручную; `null` — Free. Values:
     * `payment`, `grant`.
     */
    public readonly ?string $source;

    /**
     * До какого момента действует тариф; `null` — Free. Продление само не происходит: следующий месяц нужно
     * оплатить.
     */
    public readonly ?\DateTimeImmutable $periodEnd;

    /**
     * Опции к тарифу, которые действуют сейчас.
     * @var list<PlanAddon>
     */
    public readonly array $addons;

    /**
     * Опции, оплаченные вперёд вместе с продлением тарифа: начнут действовать с `periodStart`.
     * @var list<PlanAddon>
     */
    public readonly array $addonsAhead;

    /** Что аккаунт может сейчас: тариф вместе с опциями. */
    public readonly PlanLimits $limits;

    /** Сколько из лимитов занято. */
    public readonly PlanUsage $usage;

    /**
     * Что продаётся: тарифы и опции к платным тарифам, по порядку.
     * @var list<PlanOffer>
     */
    public readonly array $offers;

    protected function hydrate(array $data): void
    {
        $this->enabled = self::bool($data, 'enabled');
        $this->payments = self::bool($data, 'payments');
        $this->plan = self::stringOrNull($data, 'plan');
        $this->source = self::stringOrNull($data, 'source');
        $this->periodEnd = self::dateOrNull($data, 'periodEnd');
        $this->addons = self::models($data, 'addons', PlanAddon::class);
        $this->addonsAhead = self::models($data, 'addonsAhead', PlanAddon::class);
        $this->limits = self::model($data, 'limits', PlanLimits::class);
        $this->usage = self::model($data, 'usage', PlanUsage::class);
        $this->offers = self::models($data, 'offers', PlanOffer::class);
    }
}
