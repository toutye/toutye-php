<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Types;

/**
 * @phpstan-import-type PhoneNumber from Types
 * @phpstan-import-type NumberList from Types
 */
final class Numbers extends Resource
{
    /**
     * Your WhatsApp numbers.
     *
     * @return NumberList
     */
    public function list(): array
    {
        /** @var NumberList $answer */
        $answer = $this->http->request('GET', '/v1/numbers');

        return $answer;
    }

    /**
     * All numbers (this list is not paged: one call).
     *
     * @return \Generator<int, PhoneNumber, mixed, void>
     */
    public function listAutoPaging(): \Generator
    {
        /** @var \Generator<int, PhoneNumber, mixed, void> */
        return $this->autoPage('/v1/numbers', [], null);
    }
}
