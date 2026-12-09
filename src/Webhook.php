<?php

declare(strict_types=1);

namespace Toutye;

/**
 * Check Toutye webhook deliveries.
 *
 * `Toutye-Timestamp` is Unix seconds; `Toutye-Signature` is `v1=<hex>`, or several separated by
 * commas while a secret change overlaps; hex is HMAC-SHA256 of `<timestamp>.<raw body>` with the
 * endpoint's signing secret.
 *
 * @phpstan-import-type WebhookEvent from Types
 */
final class Webhook
{
    /**
     * Check a delivery and return its event.
     *
     * @param string $payload The raw body exactly as received (file_get_contents('php://input')).
     * @param array<string, string|list<string>> $headers The request headers, any case
     *     (getallheaders(), or a PSR-7 request's getHeaders()).
     * @return WebhookEvent
     * @throws SignatureError When no v1= signature matches, or the timestamp is more than
     *     $tolerance seconds from now.
     */
    public static function verify(string $payload, array $headers, string $secret, int $tolerance = 300): array
    {
        $ts = trim(self::header($headers, 'Toutye-Timestamp'));
        $sig = self::header($headers, 'Toutye-Signature');
        if ($ts === '' || $sig === '') {
            throw new SignatureError('The Toutye-Timestamp or Toutye-Signature header is missing.');
        }
        if (!ctype_digit($ts)) {
            throw new SignatureError('The Toutye-Timestamp header is not a Unix time.');
        }
        $timestamp = (int) $ts;
        if (abs(time() - $timestamp) > $tolerance) {
            throw new SignatureError('The timestamp is too far from now: refuse it (a replay, or a wrong clock).');
        }
        $expected = self::sign($payload, $secret, $timestamp);
        $ok = false;
        foreach (explode(',', $sig) as $part) {
            $part = trim($part);
            if (str_starts_with($part, 'v1=') && hash_equals($expected, substr($part, 3))) {
                $ok = true;
            }
        }
        if (!$ok) {
            throw new SignatureError('No signature matches: check the signing secret, and pass the raw body.');
        }
        try {
            $event = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new SignatureError('The body is not JSON.', previous: $e);
        }
        if (!is_array($event)) {
            throw new SignatureError('The body is not a JSON object.');
        }
        /** @var WebhookEvent $event */
        return $event;
    }

    /** The hex signature Toutye puts after `v1=`. */
    public static function sign(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    }

    /** @param array<string, string|list<string>> $headers */
    private static function header(array $headers, string $name): string
    {
        foreach ($headers as $k => $v) {
            if (strcasecmp((string) $k, $name) === 0) {
                return is_array($v) ? implode(',', $v) : $v;
            }
        }

        return '';
    }
}
