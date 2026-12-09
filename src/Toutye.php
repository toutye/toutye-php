<?php

declare(strict_types=1);

namespace Toutye;

use GuzzleHttp\Client as GuzzleClient;
use Psr\Http\Client\ClientInterface;
use Toutye\Internal\Http;
use Toutye\Resources\Account;
use Toutye\Resources\Campaigns;
use Toutye\Resources\Contacts;
use Toutye\Resources\Conversations;
use Toutye\Resources\Events;
use Toutye\Resources\Files;
use Toutye\Resources\Messages;
use Toutye\Resources\Numbers;
use Toutye\Resources\Pricing;
use Toutye\Resources\Templates;
use Toutye\Resources\Wallet;
use Toutye\Resources\WebhookEndpoints;

/**
 * The Toutye API client.
 *
 *     $toutye = new Toutye\Toutye(getenv('TOUTYE_API_KEY'));
 *     $toutye->messages->send(['to' => '+2250700000000', 'type' => 'text', 'text' => ['body' => 'Hello']]);
 */
final class Toutye
{
    public const VERSION = '1.0.0';
    public const DEFAULT_BASE_URL = 'https://api.toutye.com';

    public readonly Messages $messages;
    public readonly Contacts $contacts;
    public readonly Conversations $conversations;
    public readonly Templates $templates;
    public readonly Campaigns $campaigns;
    public readonly Files $files;
    public readonly Account $account;
    public readonly Numbers $numbers;
    public readonly Wallet $wallet;
    public readonly Pricing $pricing;
    public readonly WebhookEndpoints $webhookEndpoints;
    public readonly Events $events;

    private readonly Http $http;

    /**
     * @param string|null $apiKey Your API key; defaults to the TOUTYE_API_KEY environment variable.
     * @param array{
     *     baseUrl?: string,
     *     timeout?: float|int,
     *     maxRetries?: int,
     *     httpClient?: ClientInterface,
     *     sleep?: callable(float): void,
     * } $options baseUrl defaults to https://api.toutye.com (staging: https://api.staging.toutye.com);
     *     timeout is seconds per attempt (default 30; applies to the built-in Guzzle client);
     *     maxRetries (default 2) counts retries after a 429, a 5xx or a connection error;
     *     httpClient is any PSR-18 client.
     */
    public function __construct(?string $apiKey = null, array $options = [])
    {
        $env = getenv('TOUTYE_API_KEY');
        $key = $apiKey ?? ($env !== false ? $env : null);
        if ($key === null || $key === '') {
            throw new ToutyeError('Give an API key, or set TOUTYE_API_KEY.');
        }
        $timeout = (float) ($options['timeout'] ?? 30);
        $client = $options['httpClient'] ?? new GuzzleClient(['timeout' => $timeout, 'connect_timeout' => min($timeout, 10.0)]);
        $this->http = new Http(
            apiKey: $key,
            baseUrl: rtrim($options['baseUrl'] ?? self::DEFAULT_BASE_URL, '/'),
            timeout: $timeout,
            maxRetries: $options['maxRetries'] ?? 2,
            client: $client,
            sleep: $options['sleep'] ?? null,
        );
        $this->messages = new Messages($this->http);
        $this->contacts = new Contacts($this->http);
        $this->conversations = new Conversations($this->http);
        $this->templates = new Templates($this->http);
        $this->campaigns = new Campaigns($this->http);
        $this->files = new Files($this->http);
        $this->account = new Account($this->http);
        $this->numbers = new Numbers($this->http);
        $this->wallet = new Wallet($this->http);
        $this->pricing = new Pricing($this->http);
        $this->webhookEndpoints = new WebhookEndpoints($this->http);
        $this->events = new Events($this->http);
    }

    public function baseUrl(): string
    {
        return $this->http->baseUrl;
    }

    public function timeout(): float
    {
        return $this->http->timeout;
    }

    public function maxRetries(): int
    {
        return $this->http->maxRetries;
    }
}
