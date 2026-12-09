<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Types;

/**
 * @phpstan-import-type Account from Types as AccountData
 * @phpstan-import-type Balance from Types
 */
final class Account extends Resource
{
    /**
     * The account of this key.
     *
     * @return AccountData
     */
    public function get(): array
    {
        /** @var AccountData $answer */
        $answer = $this->http->request('GET', '/v1/account');

        return $answer;
    }

    /**
     * The wallet balance.
     *
     * @return Balance
     */
    public function balance(): array
    {
        /** @var Balance $answer */
        $answer = $this->http->request('GET', '/v1/account/balance');

        return $answer;
    }
}
