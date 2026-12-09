<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type PriceQuote from Types
 * @phpstan-type PriceQuoteParams array{to: string, category: 'marketing'|'utility'|'authentication'|'service', inServiceWindow?: bool, numberId?: string}
 */
final class Pricing extends Resource
{
    /**
     * The price of one message to this phone, in micros.
     *
     * @param PriceQuoteParams $params
     * @return PriceQuote
     */
    public function quote(array $params): array
    {
        /** @var PriceQuote $answer */
        $answer = $this->http->request('GET', '/v1/pricing/quote', array_map([Http::class, 'iso'], $params));

        return $answer;
    }
}
