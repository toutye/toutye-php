<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type Campaign from Types
 * @phpstan-import-type CampaignList from Types
 * @phpstan-type CampaignCreateParams array{name: string, numberId: string, templateId: string, variables?: array<string, string>, audience: array{groupIds?: list<string>, contactIds?: list<string>}, scheduledAt?: string|\DateTimeInterface, ratePerMinute?: int}
 * @phpstan-type CampaignListParams array{status?: string}
 */
final class Campaigns extends Resource
{
    /**
     * Create a campaign.
     *
     * @param CampaignCreateParams $params
     * @return Campaign
     */
    public function create(array $params): array
    {
        /** @var Campaign $answer */
        $answer = $this->http->request('POST', '/v1/campaigns', [], array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * Your campaigns.
     *
     * @param CampaignListParams $params
     * @return CampaignList
     */
    public function list(array $params = []): array
    {
        /** @var CampaignList $answer */
        $answer = $this->http->request('GET', '/v1/campaigns', array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * All campaigns (this list is not paged: one call).
     *
     * @param CampaignListParams $params
     * @return \Generator<int, Campaign, mixed, void>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        /** @var \Generator<int, Campaign, mixed, void> */
        return $this->autoPage('/v1/campaigns', $params, null);
    }

    /**
     * A campaign with its figures.
     *
     * @return Campaign
     */
    public function get(string $campaignId): array
    {
        /** @var Campaign $answer */
        $answer = $this->http->request('GET', '/v1/campaigns/' . self::id($campaignId));

        return $answer;
    }

    /**
     * Launch a campaign.
     *
     * @return Campaign
     */
    public function launch(string $campaignId): array
    {
        /** @var Campaign $answer */
        $answer = $this->http->request('POST', '/v1/campaigns/' . self::id($campaignId) . '/launch');

        return $answer;
    }

    /**
     * Pause a campaign.
     *
     * @return Campaign
     */
    public function pause(string $campaignId): array
    {
        /** @var Campaign $answer */
        $answer = $this->http->request('POST', '/v1/campaigns/' . self::id($campaignId) . '/pause');

        return $answer;
    }
}
