<?php

declare(strict_types=1);

namespace StreamFarm\Resource;

use StreamFarm\Model\Stats as StatsReport;

/** Time on air, traffic and broadcasts (`streams:read`). */
final class Stats extends Resource
{
    /**
     * A period's totals, by day or month.
     *
     * @param string|null $from       the first day, `YYYY-MM-DD`; by default 30 days (12 months by month) before `$to`
     * @param string|null $to         the last day, included; today by default
     * @param string|null $interval   `day` (up to 400) or `month` (up to 60); `day` by default
     * @param string|null $timeZone   an IANA time zone for the days, e.g. `Europe/Moscow`; UTC by default
     * @param string|null $streamUuid only this stream
     */
    public function get(?string $from = null, ?string $to = null, ?string $interval = null, ?string $timeZone = null, ?string $streamUuid = null): StatsReport
    {
        return $this->item(StatsReport::class, 'GET', '/stats', [
            'from' => $from, 'to' => $to, 'interval' => $interval, 'timeZone' => $timeZone, 'streamUuid' => $streamUuid,
        ]);
    }
}
