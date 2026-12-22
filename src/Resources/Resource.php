<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;

/** @internal */
abstract class Resource
{
    public function __construct(protected readonly Http $http)
    {
    }

    protected static function id(string $id): string
    {
        return rawurlencode($id);
    }

    /**
     * The JSON body: times in ISO 8601, and an empty map as {} (PHP would write []).
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    protected static function body(array $params, string $map): array
    {
        if (($params[$map] ?? null) === []) {
            $params[$map] = new \stdClass();
        }

        return array_map([Http::class, 'iso'], $params);
    }

    /**
     * Every item of a list, page after page. Paged lists answer `hasMore`; while it is true the
     * next page is asked with `before` = the `$cursor` field of the last item (createdAt; created
     * for events) and `beforeId` = its id. Numbers and webhook endpoints are not paged ($cursor null): one call.
     *
     * @param array<string, mixed> $query
     * @return \Generator<int, mixed, mixed, void>
     */
    protected function autoPage(string $path, array $query, ?string $cursor): \Generator
    {
        $query = array_map([Http::class, 'iso'], $query);
        while (true) {
            $page = $this->http->request('GET', $path, $query);
            $items = is_array($page) && isset($page['data']) && is_array($page['data']) ? array_values($page['data']) : [];
            foreach ($items as $item) {
                yield $item;
            }
            $hasMore = is_array($page) && ($page['hasMore'] ?? false) === true;
            if ($cursor === null || !$hasMore || $items === []) {
                return;
            }
            $last = $items[count($items) - 1];
            $next = is_array($last) ? ($last[$cursor] ?? null) : null;
            if (!is_string($next) || $next === '') {
                return;
            }
            $query['before'] = $next;
            $query['beforeId'] = $last['id'] ?? null;
        }
    }
}
