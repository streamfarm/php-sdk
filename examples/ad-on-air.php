<?php

/**
 * An ad in the broadcast: adds an ad with its advertiser and ERID (the law
 * on advertising), waits for the broadcast and shows it in the overlay for a
 * minute.
 *
 *   STREAMFARM_API_KEY=sf_… php examples/ad-on-air.php <streamUuid>
 *
 * Scopes: ads:write, overlay:write, streams:read, streams:write. The stream must
 * be transcoded (the «Реклама» add-on) with «Реклама от спонсоров» on.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use StreamFarm\Exception\ConflictException;
use StreamFarm\StreamFarm;

$streamId = $argv[1] ?? throw new InvalidArgumentException('Usage: php examples/ad-on-air.php <streamUuid>');

$sf = new StreamFarm();

if (!$sf->streams->get($streamId)->hasPaidPromotion) {
    $sf->streams->update($streamId, ['hasPaidPromotion' => true]);
}

$ad = $sf->ads->create($streamId, [
    'title' => 'Скидка 20% по промокоду STREAM',
    'advertiser' => 'ООО «Ромашка»',
    'erid' => '2SDnjdXxyz1',
]);

$sf->streams->waitUntilLive($streamId, timeout: 1800);
try {
    $overlay = $sf->overlay->show($streamId, $ad->uuid, durationSec: 60);
    echo 'On air until ' . $overlay->shownUntil?->format(DATE_ATOM) . "\n";
} catch (ConflictException $error) {
    // stream_not_transcoded, paid_promotion_off, stream_not_live: the code says which.
    echo "Not shown: {$error->getErrorCode()}\n";
}
