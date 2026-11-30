<?php

declare(strict_types=1);

namespace StreamFarm\Tests\Unit;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * A PSR-18 client that answers from its replies in turn (the last one again
 * once they run out) and keeps every request it got.
 */
final class FakeHttp implements ClientInterface
{
    /** @var list<RequestInterface> */
    public array $requests = [];

    /** @var list<ResponseInterface|\Throwable|\Closure(RequestInterface): (ResponseInterface|\Throwable)> */
    private array $replies;

    private int $next = 0;

    /**
     * @param ResponseInterface|\Throwable|\Closure(RequestInterface): (ResponseInterface|\Throwable) ...$replies
     */
    public function __construct(ResponseInterface|\Throwable|\Closure ...$replies)
    {
        $this->replies = array_values($replies);
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $reply = $this->replies[min($this->next++, \count($this->replies) - 1)] ?? throw new \LogicException('FakeHttp: no reply');
        if ($reply instanceof \Closure) {
            $reply = $reply($request);
        }
        if ($reply instanceof \Throwable) {
            throw $reply;
        }

        return $reply;
    }

    /** The last request's path under the API's base URL. */
    public function path(int $index = -1): string
    {
        $request = $this->request($index);

        return substr($request->getUri()->getPath(), \strlen('/api/public/v1'));
    }

    public function request(int $index = -1): RequestInterface
    {
        $request = $this->requests[$index < 0 ? \count($this->requests) + $index : $index] ?? null;
        if (null === $request) {
            throw new \LogicException('FakeHttp: no such request');
        }

        return $request;
    }

    /**
     * The request's JSON body, decoded; null without one.
     */
    public function body(int $index = -1): mixed
    {
        $text = (string) $this->request($index)->getBody();

        return '' === $text ? null : json_decode($text, true, 512, \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function json(mixed $body, int $status = 200, array $headers = []): Response
    {
        return new Response(
            $status,
            ['Content-Type' => 'application/json', 'X-Correlation-Id' => 'corr-1'] + $headers,
            204 === $status ? '' : json_encode($body, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES),
        );
    }

    /**
     * @param array<string, string> $headers
     */
    public static function error(int $status, string $code, string $message = 'refused', array $headers = [], mixed $details = null): Response
    {
        $error = ['code' => $code, 'message' => $message];
        if (null !== $details) {
            $error['details'] = $details;
        }

        return self::json(['error' => $error], $status, $headers);
    }
}
