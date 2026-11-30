<?php

/**
 * The API's OpenAPI document, kept in spec/openapi.json: the contract tests
 * check the SDK against it.
 *
 *   php tools/spec.php update   — download the live document into spec/
 *   php tools/spec.php check    — exit 1 if the live document differs from spec/
 *
 * STREAMFARM_SPEC_URL overrides where the document comes from (a local stack:
 * http://localhost:3001/api/public/v1/openapi.json).
 */

declare(strict_types=1);

$url = getenv('STREAMFARM_SPEC_URL') ?: 'https://api.streamfarm.ru/api/public/v1/openapi.json';
$file = __DIR__ . '/../spec/openapi.json';

/** The live document, formatted as spec/ keeps it. */
$live = static function () use ($url): string {
    $context = stream_context_create(['http' => ['header' => "Accept: application/json\r\n", 'timeout' => 30]]);
    $text = @file_get_contents($url, false, $context);
    if (false === $text) {
        fwrite(\STDERR, "Can't read $url\n");
        exit(1);
    }

    return json_encode(json_decode($text, false, 512, \JSON_THROW_ON_ERROR), \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR) . "\n";
};

/**
 * Each operation as `METHOD path`, to say what was added or removed.
 *
 * @return list<string>
 */
$operations = static function (string $text): array {
    $doc = json_decode($text, true, 512, \JSON_THROW_ON_ERROR);
    $ops = [];
    foreach ($doc['paths'] as $path => $methods) {
        foreach (array_keys($methods) as $method) {
            $ops[] = strtoupper($method) . ' ' . $path;
        }
    }

    return $ops;
};

/** The document's content, whatever its formatting. */
$canonical = static fn(string $text): mixed => json_decode($text, true, 512, \JSON_THROW_ON_ERROR);

switch ($argv[1] ?? '') {
    case 'update':
        file_put_contents($file, $live());
        echo "spec/openapi.json updated from $url\n";
        break;
    case 'check':
        $current = (string) file_get_contents($file);
        $latest = $live();
        if ($canonical($current) === $canonical($latest)) {
            echo "spec/openapi.json matches the live API\n";
            break;
        }
        [$had, $has] = [$operations($current), $operations($latest)];
        foreach (array_diff($has, $had) as $op) {
            echo "+ $op\n";
        }
        foreach (array_diff($had, $has) as $op) {
            echo "- $op\n";
        }
        fwrite(\STDERR, "The live API's document differs from spec/openapi.json ($url).\nRun `composer spec:update`, then bring the SDK up to it.\n");
        exit(1);
    default:
        fwrite(\STDERR, "Usage: php tools/spec.php update|check\n");
        exit(2);
}
