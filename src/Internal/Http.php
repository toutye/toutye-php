<?php

declare(strict_types=1);

namespace Toutye\Internal;

use GuzzleHttp\Psr7\HttpFactory;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Toutye\AuthenticationError;
use Toutye\ConflictError;
use Toutye\ConnectionError;
use Toutye\NotFoundError;
use Toutye\PermissionError;
use Toutye\RateLimitError;
use Toutye\ServerError;
use Toutye\Toutye;
use Toutye\ToutyeError;
use Toutye\ValidationError;

/**
 * Sends one call with the key, the JSON body and the retries. Used by the resources.
 *
 * @internal
 */
final class Http
{
    private const MAX_RETRY_AFTER = 60.0;

    /** @var \Closure(float): void */
    private \Closure $sleep;

    /**
     * @param (callable(float): void)|null $sleep
     */
    public function __construct(
        public readonly string $apiKey,
        public readonly string $baseUrl,
        public readonly float $timeout,
        public readonly int $maxRetries,
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requests = new HttpFactory(),
        private readonly StreamFactoryInterface $streams = new HttpFactory(),
        ?callable $sleep = null,
    ) {
        $this->sleep = $sleep !== null ? \Closure::fromCallable($sleep) : static function (float $s): void {
            usleep((int) round($s * 1_000_000));
        };
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $headers
     * @param array{data: string|StreamInterface, contentType: string}|null $raw
     */
    public function request(string $method, string $path, array $query = [], mixed $json = null, array $headers = [], ?array $raw = null): mixed
    {
        $url = $this->baseUrl . $path;
        $q = self::query($query);
        if ($q !== '') {
            $url .= '?' . $q;
        }
        $request = $this->requests->createRequest($method, $url)
            ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
            ->withHeader('User-Agent', 'toutye-php/' . Toutye::VERSION)
            ->withHeader('Accept', 'application/json');
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($raw !== null) {
            $body = is_string($raw['data']) ? $this->streams->createStream($raw['data']) : $raw['data'];
            $request = $request->withHeader('Content-Type', $raw['contentType'])->withBody($body);
        } elseif ($json !== null) {
            $encoded = $json === [] ? '{}' : json_encode($json, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $request = $request->withHeader('Content-Type', 'application/json')->withBody($this->streams->createStream($encoded));
        }
        // A retry must never do a thing twice: only reads, deletes and keyed POSTs are retried.
        $retryable = $method === 'GET' || $method === 'DELETE' || $request->hasHeader('Idempotency-Key');

        for ($attempt = 0; ; $attempt++) {
            $canRetry = $retryable && $attempt < $this->maxRetries;
            if ($request->getBody()->isSeekable()) {
                $request->getBody()->rewind();
            }
            try {
                $response = $this->client->sendRequest($request);
            } catch (NetworkExceptionInterface $e) {
                if ($canRetry) {
                    ($this->sleep)(self::backoff($attempt));
                    continue;
                }
                throw new ConnectionError('Could not reach ' . $this->baseUrl . ': ' . $e->getMessage(), previous: $e);
            } catch (ClientExceptionInterface $e) {
                throw new ConnectionError('Could not reach ' . $this->baseUrl . ': ' . $e->getMessage(), previous: $e);
            }
            $status = $response->getStatusCode();
            if ($status >= 200 && $status < 300) {
                return self::decode($response);
            }
            $retryAfter = self::retryAfter($response->getHeaderLine('Retry-After'));
            if ($canRetry && ($status === 429 || $status >= 500)) {
                ($this->sleep)($retryAfter !== null ? min($retryAfter, self::MAX_RETRY_AFTER) : self::backoff($attempt));
                continue;
            }
            throw self::error($response, $retryAfter);
        }
    }

    /** Wait before retry n (0-based): 0.5 s, 1 s, 2 s ... at most 8 s, less up to a quarter at random. */
    public static function backoff(int $attempt): float
    {
        return min(0.5 * (2 ** $attempt), 8.0) * (1 - (mt_rand() / mt_getrandmax()) * 0.25);
    }

    /** Seconds from a Retry-After header (seconds or an HTTP date), or null. */
    public static function retryAfter(string $value): ?float
    {
        if ($value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return max(0.0, (float) $value);
        }
        $at = strtotime($value);
        return $at === false ? null : max(0.0, (float) ($at - time()));
    }

    /** A time as the API takes it: ISO 8601 in UTC with a Z. In an array, every time inside it. */
    public static function iso(mixed $value): mixed
    {
        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
        }
        return is_array($value) ? array_map(self::iso(...), $value) : $value;
    }

    /** @param array<string, mixed> $query */
    public static function query(array $query): string
    {
        $out = [];
        foreach ($query as $k => $v) {
            if ($v === null) {
                continue;
            }
            if (is_bool($v)) {
                $v = $v ? 'true' : 'false';
            }
            $v = self::iso($v);
            $out[$k] = is_scalar($v) ? (string) $v : '';
        }
        return http_build_query($out, '', '&', PHP_QUERY_RFC3986);
    }

    private static function decode(ResponseInterface $response): mixed
    {
        $text = (string) $response->getBody();
        if ($text === '') {
            return null;
        }
        try {
            return json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $text;
        }
    }

    private static function error(ResponseInterface $response, ?float $retryAfter): ToutyeError
    {
        $status = $response->getStatusCode();
        $body = self::decode($response);
        $e = is_array($body) && isset($body['error']) && is_array($body['error']) ? $body['error'] : [];
        $message = isset($e['message']) && is_string($e['message']) ? $e['message'] : (is_string($body) && $body !== '' ? $body : 'HTTP ' . $status);
        $code = isset($e['code']) && is_string($e['code']) ? $e['code'] : null;
        $field = isset($e['field']) && is_string($e['field']) ? $e['field'] : null;
        $requestId = $response->getHeaderLine('X-Request-Id') ?: null;
        return match (true) {
            $status === 400, $status === 422 => new ValidationError($message, $status, $code, $field, $requestId),
            $status === 401 => new AuthenticationError($message, $status, $code, $field, $requestId),
            $status === 403 => new PermissionError($message, $status, $code, $field, $requestId),
            $status === 404 => new NotFoundError($message, $status, $code, $field, $requestId),
            $status === 409 => new ConflictError($message, $status, $code, $field, $requestId),
            $status === 429 => new RateLimitError($message, $status, $code, $field, $requestId, $retryAfter),
            $status >= 500 => new ServerError($message, $status, $code, $field, $requestId),
            default => new ToutyeError($message, $status, $code, $field, $requestId),
        };
    }
}
