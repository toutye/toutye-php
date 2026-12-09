<?php

declare(strict_types=1);

namespace Toutye\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;
use Toutye\Toutye;

/** A fake HTTP layer: answers in order, records each request and each wait. */
final class Fake
{
    /** @var list<array{request: RequestInterface}> */
    public array $history = [];

    /** @var list<float> */
    public array $waits = [];

    private MockHandler $mock;

    public function __construct(mixed ...$answers)
    {
        $this->mock = new MockHandler(array_values($answers));
    }

    public function client(): Toutye
    {
        $stack = HandlerStack::create($this->mock);
        /** @var array<int, array{request: RequestInterface}> $history */
        $history = &$this->history;
        $stack->push(Middleware::history($history));

        return new Toutye('tk_test_123', [
            'baseUrl' => 'https://api.example.test/',
            'httpClient' => new Client(['handler' => $stack]),
            'sleep' => function (float $s): void {
                $this->waits[] = $s;
            },
        ]);
    }

    public function request(int $i): RequestInterface
    {
        return $this->history[$i]['request'];
    }

    public function body(int $i): mixed
    {
        return json_decode((string) $this->request($i)->getBody(), true);
    }

    /**
     * @param array<string, string> $headers
     */
    public static function json(int $status, mixed $body = [], array $headers = []): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'] + $headers, (string) json_encode($body));
    }

    /**
     * @param array<string, string> $headers
     */
    public static function err(int $status, array $headers = []): Response
    {
        return self::json($status, ['error' => ['code' => 'x', 'message' => 'x']], $headers);
    }

    /**
     * @param array<string, mixed> $over
     * @return array<string, mixed>
     */
    public static function message(array $over = []): array
    {
        return $over + [
            'id' => 'msg_1', 'conversationId' => null, 'contactId' => null, 'from' => 'num_1', 'to' => '+15550001111',
            'direction' => 'out', 'type' => 'text', 'content' => ['body' => 'hi'], 'status' => 'queued', 'error' => null,
            'category' => null, 'priceMicros' => null, 'source' => 'api', 'clientRef' => null, 'scheduledAt' => null,
            'sentAt' => null, 'deliveredAt' => null, 'readAt' => null, 'failedAt' => null, 'erasedAt' => null,
            'createdAt' => '2026-12-09T10:00:00.000Z',
        ];
    }
}
