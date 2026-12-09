<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type Event from Types
 * @phpstan-import-type EventList from Types
 * @phpstan-type EventListParams array{limit?: int, before?: string|\DateTimeInterface, beforeId?: string, type?: string}
 */
final class Events extends Resource
{
    /**
     * One page of events, newest first.
     *
     * @param EventListParams $params
     * @return EventList
     */
    public function list(array $params = []): array
    {
        /** @var EventList $answer */
        $answer = $this->http->request('GET', '/v1/events', array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * Every event. Events carry `created` (not createdAt): it is the next page's `before`.
     *
     * @param EventListParams $params
     * @return \Generator<int, Event, mixed, void>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        /** @var \Generator<int, Event, mixed, void> */
        return $this->autoPage('/v1/events', $params, 'created');
    }
}
