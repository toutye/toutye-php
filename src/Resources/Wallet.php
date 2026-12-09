<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Types;

/**
 * @phpstan-import-type Wallet from Types as WalletData
 */
final class Wallet extends Resource
{
    /**
     * The wallet balance.
     *
     * @return WalletData
     */
    public function get(): array
    {
        /** @var WalletData $answer */
        $answer = $this->http->request('GET', '/v1/wallet');

        return $answer;
    }
}
