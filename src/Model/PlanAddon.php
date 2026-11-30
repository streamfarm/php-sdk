<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * An add-on of the tariff and its period.
 *
 * The API document's `Plan.addons[]`, `Plan.addonsAhead[]`.
 */
final class PlanAddon extends Model
{
    /** `ads` — «Реклама», `studio` — «Студия». */
    public readonly string $code;

    /** Название. */
    public readonly string $name;

    /** С какого момента действует. */
    public readonly \DateTimeImmutable $periodStart;

    /** До какого момента действует. */
    public readonly \DateTimeImmutable $periodEnd;

    protected function hydrate(array $data): void
    {
        $this->code = self::string($data, 'code');
        $this->name = self::string($data, 'name');
        $this->periodStart = self::date($data, 'periodStart');
        $this->periodEnd = self::date($data, 'periodEnd');
    }
}
