<?php

declare(strict_types=1);

namespace StreamFarm\Model;

/**
 * The account's statistics of a period.
 *
 * The API document's `Stats`.
 */
final class Stats extends Model
{
    /** Первый день периода, `YYYY-MM-DD` (у месяцев — первое число). `YYYY-MM-DD`. */
    public readonly string $from;

    /** Последний день периода включительно (у месяцев — первое число последнего). `YYYY-MM-DD`. */
    public readonly string $to;

    /** По дням или по месяцам. Values: `day`, `month`. */
    public readonly string $interval;

    /** Часовой пояс, в котором считаются дни и месяцы. */
    public readonly string $timeZone;

    /**
     * С какого дня ведётся история эфиров (со 2 ноября 2026): раньше по дням ничего нет, а по месяцам — только
     * месячные итоги аккаунта. `null` — истории ещё нет. `YYYY-MM-DD`.
     */
    public readonly ?string $historyFrom;

    /** Итоги периода. */
    public readonly StatsTotals $totals;

    /**
     * Предыдущий период той же длины, для сравнения; `null` — по месяцам или когда история эфиров его не
     * покрывает.
     */
    public readonly ?StatsPrevious $previous;

    /**
     * По дню или месяцу на каждую корзину периода, по порядку.
     * @var list<StatsBucket>
     */
    public readonly array $buckets;

    /**
     * По видам площадок, больше времени — раньше; по истории эфиров.
     * @var list<StatsPlatform>
     */
    public readonly array $platforms;

    /**
     * По трансляциям, больше времени — раньше; по истории эфиров.
     * @var list<StatsStream>
     */
    public readonly array $streams;

    protected function hydrate(array $data): void
    {
        $this->from = self::string($data, 'from');
        $this->to = self::string($data, 'to');
        $this->interval = self::string($data, 'interval');
        $this->timeZone = self::string($data, 'timeZone');
        $this->historyFrom = self::stringOrNull($data, 'historyFrom');
        $this->totals = self::model($data, 'totals', StatsTotals::class);
        $this->previous = self::modelOrNull($data, 'previous', StatsPrevious::class);
        $this->buckets = self::models($data, 'buckets', StatsBucket::class);
        $this->platforms = self::models($data, 'platforms', StatsPlatform::class);
        $this->streams = self::models($data, 'streams', StatsStream::class);
    }
}
