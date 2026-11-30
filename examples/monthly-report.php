<?php

/**
 * Last month in numbers: time on air and traffic by Moscow days, then the
 * month's broadcasts (times in UTC) and how each ended.
 *
 *   STREAMFARM_API_KEY=sf_… php examples/monthly-report.php
 *
 * Scope: streams:read.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use StreamFarm\StreamFarm;

$sf = new StreamFarm();

$utc = new DateTimeZone('UTC');
$from = new DateTimeImmutable('first day of last month 00:00', $utc);
$to = new DateTimeImmutable('last day of last month 00:00', $utc);
$hours = static fn(int $seconds): string => number_format($seconds / 3600, 1);
$gb = static fn(int $bytes): string => number_format($bytes / 1e9, 2);

$stats = $sf->stats->get(from: $from->format('Y-m-d'), to: $to->format('Y-m-d'), interval: 'day', timeZone: 'Europe/Moscow');
echo sprintf(
    "%s … %s: %s h on air, %d broadcasts, %s GB in, %s GB out\n",
    $from->format('Y-m-d'),
    $to->format('Y-m-d'),
    $hours($stats->totals->seconds),
    $stats->totals->broadcasts,
    $gb($stats->totals->bytesIn),
    $gb($stats->totals->bytesOut),
);
foreach ($stats->platforms as $platform) {
    echo "  {$platform->type}: {$hours($platform->seconds)} h\n";
}

foreach ($sf->broadcasts->all(from: $from, to: $to->modify('+1 day')) as $broadcast) {
    echo sprintf(
        "%s  %s  %d min  %s\n",
        $broadcast->startedAt->format('Y-m-d H:i'),
        $broadcast->stream->name ?? '(deleted stream)',
        intdiv($broadcast->seconds, 60),
        $broadcast->endReason ?? 'on air',
    );
}
