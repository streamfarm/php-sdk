<?php

/**
 * A stream from scratch: made in the first region the API lists, pushed to Twitch (with
 * the key saved in the account) and to an RTMP server of your own; prints
 * what to put into OBS and waits for the broadcast.
 *
 *   STREAMFARM_API_KEY=sf_… php examples/stream-setup.php
 *
 * Scopes: streams:write, streams:credentials, platforms:write, streams:read.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use StreamFarm\ErrorCode;
use StreamFarm\Exception\ConflictException;
use StreamFarm\Exception\WaitTimeoutException;
use StreamFarm\PlatformType;
use StreamFarm\StreamCategory;
use StreamFarm\StreamFarm;

$sf = new StreamFarm();

$region = $sf->regions->list()[0] ?? throw new RuntimeException('No region to make a stream in');

$stream = $sf->streams->create([
    'name' => 'Вечерний эфир',
    'regionUuid' => $region->uuid,
    'category' => StreamCategory::GAMING,
    'description' => 'Играем и отвечаем на вопросы',
]);
echo "Stream {$stream->uuid} in {$region->name}\n";

try {
    // OK, Twitch and GoodGame take the key saved in the account when none is given.
    $sf->platforms->add($stream->uuid, ['type' => PlatformType::TWITCH]);
} catch (ConflictException $error) {
    if (ErrorCode::CONNECTION_REQUIRED !== $error->getErrorCode()) {
        throw $error;
    }
    echo "Twitch: connect it, or save its key, in the account first\n";
}
$sf->platforms->add($stream->uuid, ['type' => PlatformType::CUSTOM_1, 'server' => 'rtmp://live.example.org/app', 'key' => 'my-key']);

$credentials = $sf->streams->credentials($stream->uuid);
echo "OBS → Settings → Stream → Custom:\n";
echo "  Server:     {$credentials->rtmp->server}\n";
echo "  Stream key: {$credentials->rtmp->key}\n";
if (null !== $credentials->whip) {
    echo "  or WHIP:    {$credentials->whip->url} (Bearer token: {$credentials->whip->bearerToken})\n";
}

try {
    $live = $sf->streams->waitUntilLive($stream->uuid, timeout: 600);
    echo sprintf("Live: %s at %d kbit/s, player %s\n", $live->stats->resolution ?? '?', $live->stats->bitrateKbps, $live->playerUrl);
} catch (WaitTimeoutException) {
    echo "No broadcast in 10 minutes\n";
}
