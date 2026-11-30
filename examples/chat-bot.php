<?php

/**
 * A chat moderator: follows the stream's chat on every platform, deletes
 * comments with forbidden words and gives their authors a 10-minute timeout.
 *
 *   STREAMFARM_API_KEY=sf_… php examples/chat-bot.php <streamUuid>
 *
 * Scopes: comments:read, comments:moderate. The unified chat comes with the Pro tariff.
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use StreamFarm\Chat\ChatEvent;
use StreamFarm\Exception\ApiException;
use StreamFarm\StreamFarm;

$streamId = $argv[1] ?? throw new InvalidArgumentException('Usage: php examples/chat-bot.php <streamUuid>');
$forbidden = ['/казино/iu', '#https?://\S+#i'];

$sf = new StreamFarm();

$events = $sf->comments->watch($streamId, onError: static function (Throwable $error): void {
    fwrite(\STDERR, "The chat didn't answer, trying again: {$error->getMessage()}\n");
});
foreach ($events as $event) {
    if (ChatEvent::DELETED === $event->type) {
        echo "× {$event->uuid} deleted\n";
        continue;
    }
    $comment = $event->comment;
    assert(null !== $comment);
    echo "[{$comment->platform->type}] {$comment->author}: {$comment->message}\n";

    $bad = array_filter($forbidden, static fn(string $pattern): bool => 1 === preg_match($pattern, $comment->message ?? ''));
    if ($comment->isOwner || $comment->isModerator || [] === $bad) {
        continue;
    }
    try {
        $sf->comments->delete($streamId, $comment->uuid);
        $sf->comments->ban($streamId, $comment->uuid, durationSec: 600);
    } catch (ApiException $error) {
        // Not every platform lets a comment be deleted or its author banned (`not_supported`).
        fwrite(\STDERR, "Couldn't moderate {$comment->uuid}: {$error->getErrorCode()}\n");
    }
}
