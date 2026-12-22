<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type Deleted from Types
 * @phpstan-import-type Template from Types
 * @phpstan-import-type TemplateList from Types
 * @phpstan-type TemplateCreateParams array{numberId: string, name: string, language: string, category: 'marketing'|'utility'|'authentication', components: list<array<string, mixed>>}
 * @phpstan-type TemplateListParams array{limit?: int, before?: string|\DateTimeInterface, beforeId?: string, status?: string, language?: string, name?: string}
 */
final class Templates extends Resource
{
    /**
     * Create a template (sent to Meta for review).
     *
     * @param TemplateCreateParams $params
     * @return Template
     */
    public function create(array $params): array
    {
        /** @var Template $answer */
        $answer = $this->http->request('POST', '/v1/templates', [], array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * One page of templates, newest first.
     *
     * @param TemplateListParams $params
     * @return TemplateList
     */
    public function list(array $params = []): array
    {
        /** @var TemplateList $answer */
        $answer = $this->http->request('GET', '/v1/templates', array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * Every template, page after page.
     *
     * @param TemplateListParams $params
     * @return \Generator<int, Template, mixed, void>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        /** @var \Generator<int, Template, mixed, void> */
        return $this->autoPage('/v1/templates', $params, 'createdAt');
    }

    /**
     * A template.
     *
     * @return Template
     */
    public function get(string $templateId): array
    {
        /** @var Template $answer */
        $answer = $this->http->request('GET', '/v1/templates/' . self::id($templateId));

        return $answer;
    }

    /**
     * Delete a template.
     *
     * @return Deleted
     */
    public function delete(string $templateId): array
    {
        /** @var Deleted $answer */
        $answer = $this->http->request('DELETE', '/v1/templates/' . self::id($templateId));

        return $answer;
    }
}
