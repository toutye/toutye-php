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
     * Every item of a list, page after page. Paged lists ask for the next page with `before` =
     * the `$cursor` field of the last item (createdAt; created for events) and `beforeId` = its
     * id, and stop at an empty page, or a short one when a limit was given. Unpaged lists
     * ($cursor null) make one call.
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
            if ($cursor === null || $items === []) {
                return;
            }
            $limit = $query['limit'] ?? null;
            if (is_int($limit) && count($items) < $limit) {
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
