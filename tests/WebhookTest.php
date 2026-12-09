<?php

declare(strict_types=1);

namespace Toutye\Tests;

use PHPUnit\Framework\TestCase;
use Toutye\SignatureError;
use Toutye\Webhook;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test_secret';
    private const BODY = '{"id":"evt_1","type":"message.delivered","created":"2026-12-09T10:00:00.000Z","data":{"messageId":"msg_1","conversationId":null,"to":"+1","campaignId":null,"at":"2026-12-09T10:00:00.000Z"}}';

    /** Written out from the documented rule, not with the library's own sign(). */
    private static function mac(string $secret, int $ts, string $body): string
    {
        return hash_hmac('sha256', "{$ts}.{$body}", $secret);
    }

    public function testGoodSignatureReturnsTheEvent(): void
    {
        $ts = time();
        $event = Webhook::verify(self::BODY, ['Toutye-Timestamp' => (string) $ts, 'Toutye-Signature' => 'v1=' . self::mac(self::SECRET, $ts, self::BODY)], self::SECRET);
        self::assertSame('message.delivered', $event['type']);
        self::assertSame('evt_1', $event['id']);
    }

    public function testPsr7StyleHeadersInAnyCase(): void
    {
        $ts = time();
        $headers = ['toutye-timestamp' => [(string) $ts], 'TOUTYE-SIGNATURE' => ['v1=' . self::mac(self::SECRET, $ts, self::BODY)]];
        self::assertSame('evt_1', Webhook::verify(self::BODY, $headers, self::SECRET)['id']);
    }

    /** @return list<array{string, array<string, string>}> */
    public static function bad(): array
    {
        $ts = time();

        return [
            [self::BODY, ['toutye-timestamp' => (string) $ts, 'toutye-signature' => 'v1=' . self::mac('whsec_other', $ts, self::BODY)]],
            [self::BODY . ' ', ['toutye-timestamp' => (string) $ts, 'toutye-signature' => 'v1=' . self::mac(self::SECRET, $ts, self::BODY)]],
            [self::BODY, ['toutye-timestamp' => (string) $ts, 'toutye-signature' => 'v0=' . self::mac(self::SECRET, $ts, self::BODY)]],
            [self::BODY, ['toutye-timestamp' => (string) $ts]],
        ];
    }

    /** @param array<string, string> $headers */
    #[\PHPUnit\Framework\Attributes\DataProvider('bad')]
    public function testBadSignature(string $body, array $headers): void
    {
        $this->expectException(SignatureError::class);
        Webhook::verify($body, $headers, self::SECRET);
    }

    public function testOldAndFutureTimestamps(): void
    {
        foreach ([time() - 301, time() + 400] as $ts) {
            try {
                Webhook::verify(self::BODY, ['toutye-timestamp' => (string) $ts, 'toutye-signature' => 'v1=' . self::mac(self::SECRET, $ts, self::BODY)], self::SECRET);
                self::fail('accepted');
            } catch (SignatureError $e) {
                self::assertStringContainsString('too far', $e->getMessage());
            }
        }
        $ts = time() - 1000;
        self::assertSame('evt_1', Webhook::verify(self::BODY, ['toutye-timestamp' => (string) $ts, 'toutye-signature' => 'v1=' . self::mac(self::SECRET, $ts, self::BODY)], self::SECRET, 1200)['id']);
    }

    public function testRotationAcceptsEitherSecret(): void
    {
        $ts = time();
        $header = 'v1=' . self::mac('whsec_new', $ts, self::BODY) . ',v1=' . self::mac('whsec_old', $ts, self::BODY);
        foreach (['whsec_old', 'whsec_new'] as $s) {
            self::assertSame('evt_1', Webhook::verify(self::BODY, ['toutye-timestamp' => (string) $ts, 'toutye-signature' => $header], $s)['id']);
        }
        $this->expectException(SignatureError::class);
        Webhook::verify(self::BODY, ['toutye-timestamp' => (string) $ts, 'toutye-signature' => $header], 'whsec_third');
    }

    public function testWebhookTestEvent(): void
    {
        $ts = time();
        $raw = '{"id":"evt_t","type":"webhook.test","created":"2026-12-09T10:00:00.000Z","data":{"message":"This is a test from Toutye."}}';
        $event = Webhook::verify($raw, ['toutye-timestamp' => (string) $ts, 'toutye-signature' => 'v1=' . self::mac(self::SECRET, $ts, $raw)], self::SECRET);
        self::assertSame('webhook.test', $event['type']);
        self::assertSame(['message' => 'This is a test from Toutye.'], $event['data']);
    }

    public function testSignMatchesTheRule(): void
    {
        self::assertSame(self::mac(self::SECRET, 1765274400, self::BODY), Webhook::sign(self::BODY, self::SECRET, 1765274400));
    }
}
