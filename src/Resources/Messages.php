<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type BatchAnswer from Types
 * @phpstan-import-type Message from Types
 * @phpstan-import-type MessageList from Types
 * @phpstan-type Media array{fileId?: string, link?: string, caption?: string, filename?: string}
 * @phpstan-type SendMessageParams array{from?: string, to?: string, conversationId?: string, type: 'text'|'image'|'video'|'audio'|'document'|'sticker'|'location'|'contacts'|'interactive'|'reaction'|'template', text?: array{body: string, previewUrl?: bool}, image?: Media, video?: Media, audio?: Media, document?: Media, sticker?: Media, location?: array{latitude: float|int, longitude: float|int, name?: string, address?: string}, contacts?: list<array<string, mixed>>, interactive?: array<string, mixed>, reaction?: array{messageId: string, emoji: string}, template?: array{id?: string, name?: string, language?: string, parameters?: list<string>, components?: list<array<string, mixed>>}, scheduledAt?: string|\DateTimeInterface, consent?: array{note: string, at?: string|\DateTimeInterface}, clientRef?: string, idempotencyKey?: string}
 * @phpstan-type MessageListParams array{limit?: int, before?: string|\DateTimeInterface, beforeId?: string, status?: string, direction?: 'in'|'out', from?: string, conversationId?: string, contactId?: string, clientRef?: string, since?: string|\DateTimeInterface}
 */
final class Messages extends Resource
{
    /**
     * Send a message. An Idempotency-Key is added when you give none, so a retry never sends twice.
     *
     * @param SendMessageParams $params
     * @param array{idempotencyKey?: string} $options
     * @return Message
     */
    public function send(array $params, array $options = []): array
    {
        $key = $options['idempotencyKey'] ?? $params['idempotencyKey'] ?? self::newKey();
        $body = array_map([Http::class, 'iso'], $params);
        $body['idempotencyKey'] = $key;
        /** @var Message $answer */
        $answer = $this->http->request('POST', '/v1/messages', [], $body, ['Idempotency-Key' => $key]);

        return $answer;
    }

    /**
     * Send many messages. The call's Idempotency-Key covers each of them by its place in the list, so
     * the same list with the same key sends once. A message with its own idempotencyKey keeps it.
     *
     * @param list<SendMessageParams> $messages
     * @param array{idempotencyKey?: string} $options
     * @return BatchAnswer
     */
    public function sendBatch(array $messages, array $options = []): array
    {
        $items = [];
        foreach ($messages as $m) {
            $items[] = array_map([Http::class, 'iso'], $m);
        }
        $key = $options['idempotencyKey'] ?? self::newKey();
        /** @var BatchAnswer $answer */
        $answer = $this->http->request('POST', '/v1/messages/batch', [], ['messages' => $items], ['Idempotency-Key' => $key]);

        return $answer;
    }

    /**
     * One page of messages, newest first.
     *
     * @param MessageListParams $params
     * @return MessageList
     */
    public function list(array $params = []): array
    {
        /** @var MessageList $answer */
        $answer = $this->http->request('GET', '/v1/messages', $params);

        return $answer;
    }

    /**
     * Every message, page after page.
     *
     * @param MessageListParams $params
     * @return \Generator<int, Message, mixed, void>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        /** @var \Generator<int, Message, mixed, void> */
        return $this->autoPage('/v1/messages', $params, 'createdAt');
    }

    /**
     * A message.
     *
     * @return Message
     */
    public function get(string $messageId): array
    {
        /** @var Message $answer */
        $answer = $this->http->request('GET', '/v1/messages/' . self::id($messageId));

        return $answer;
    }

    /**
     * Cancel a scheduled message before it goes to WhatsApp.
     *
     * @return Message
     */
    public function cancel(string $messageId): array
    {
        /** @var Message $answer */
        $answer = $this->http->request('POST', '/v1/messages/' . self::id($messageId) . '/cancel');

        return $answer;
    }

    /**
     * Erase a message's content.
     *
     * @return Message
     */
    public function erase(string $messageId): array
    {
        /** @var Message $answer */
        $answer = $this->http->request('DELETE', '/v1/messages/' . self::id($messageId));

        return $answer;
    }

    /** A random UUID v4. */
    public static function newKey(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
    }
}
