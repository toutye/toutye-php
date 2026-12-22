<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type WebhookEndpoint from Types
 * @phpstan-import-type WebhookEndpointCreated from Types
 * @phpstan-import-type WebhookEndpointDeleted from Types
 * @phpstan-import-type WebhookEndpointList from Types
 * @phpstan-type WebhookEndpointCreateParams array{url: string, events: list<string>}
 */
final class WebhookEndpoints extends Resource
{
    /**
     * Add an address. The answer carries its signing secret, once.
     *
     * @param WebhookEndpointCreateParams $params
     * @return WebhookEndpointCreated
     */
    public function create(array $params): array
    {
        /** @var WebhookEndpointCreated $answer */
        $answer = $this->http->request('POST', '/v1/webhook-endpoints', [], array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * Your webhook addresses.
     *
     * @return WebhookEndpointList
     */
    public function list(): array
    {
        /** @var WebhookEndpointList $answer */
        $answer = $this->http->request('GET', '/v1/webhook-endpoints');

        return $answer;
    }

    /**
     * All addresses (this list is not paged: one call).
     *
     * @return \Generator<int, WebhookEndpoint, mixed, void>
     */
    public function listAutoPaging(): \Generator
    {
        /** @var \Generator<int, WebhookEndpoint, mixed, void> */
        return $this->autoPage('/v1/webhook-endpoints', [], null);
    }

    /**
     * Prove ownership again: Toutye posts a challenge that your address echoes.
     *
     * @return WebhookEndpoint
     */
    public function verify(string $endpointId): array
    {
        /** @var WebhookEndpoint $answer */
        $answer = $this->http->request('POST', '/v1/webhook-endpoints/' . self::id($endpointId) . '/verify');

        return $answer;
    }

    /**
     * Remove an address. The answer says how many waiting events it will not get.
     *
     * @return WebhookEndpointDeleted
     */
    public function delete(string $endpointId): array
    {
        /** @var WebhookEndpointDeleted $answer */
        $answer = $this->http->request('DELETE', '/v1/webhook-endpoints/' . self::id($endpointId));

        return $answer;
    }
}
