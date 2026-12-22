<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type Conversation from Types
 * @phpstan-import-type ConversationList from Types
 * @phpstan-import-type ConversationWithMessages from Types
 * @phpstan-type ConversationListParams array{limit?: int, before?: string|\DateTimeInterface, beforeId?: string, status?: 'open'|'snoozed'|'closed', numberId?: string, contactId?: string, handler?: 'human'|'assistant'|'bot'}
 * @phpstan-type ConversationGetParams array{limit?: int}
 * @phpstan-type HandoverParams array{reason?: string}
 */
final class Conversations extends Resource
{
    /**
     * One page of conversations, newest first.
     *
     * @param ConversationListParams $params
     * @return ConversationList
     */
    public function list(array $params = []): array
    {
        /** @var ConversationList $answer */
        $answer = $this->http->request('GET', '/v1/conversations', array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * Every conversation, page after page.
     *
     * @param ConversationListParams $params
     * @return \Generator<int, Conversation, mixed, void>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        /** @var \Generator<int, Conversation, mixed, void> */
        return $this->autoPage('/v1/conversations', $params, 'createdAt');
    }

    /**
     * A conversation with its latest messages. `hasMore` says that there are older ones.
     *
     * @param ConversationGetParams $params
     * @return ConversationWithMessages
     */
    public function get(string $conversationId, array $params = []): array
    {
        /** @var ConversationWithMessages $answer */
        $answer = $this->http->request('GET', '/v1/conversations/' . self::id($conversationId), array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * Close a conversation.
     *
     * @return Conversation
     */
    public function close(string $conversationId): array
    {
        /** @var Conversation $answer */
        $answer = $this->http->request('POST', '/v1/conversations/' . self::id($conversationId) . '/close');

        return $answer;
    }

    /**
     * Hand the conversation over to a person.
     *
     * @param HandoverParams $params
     * @return Conversation
     */
    public function handover(string $conversationId, array $params = []): array
    {
        /** @var Conversation $answer */
        $answer = $this->http->request('POST', '/v1/conversations/' . self::id($conversationId) . '/handover', [], array_map([Http::class, 'iso'], $params));

        return $answer;
    }
}
