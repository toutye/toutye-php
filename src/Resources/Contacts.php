<?php

declare(strict_types=1);

namespace Toutye\Resources;

use Toutye\Internal\Http;
use Toutye\Types;

/**
 * @phpstan-import-type Contact from Types
 * @phpstan-import-type ContactErase from Types
 * @phpstan-import-type ContactList from Types
 * @phpstan-type ContactCreateParams array{phone: string, name?: string, email?: string, language?: string, fields?: array<string, string>, tags?: list<string>}
 * @phpstan-type ContactListParams array{limit?: int, before?: string|\DateTimeInterface, beforeId?: string, search?: string, tag?: string, phone?: string, erased?: bool}
 * @phpstan-type ContactUpdateParams array{name?: string, email?: string, language?: string, fields?: array<string, string|null>, tags?: list<string>}
 * @phpstan-type ConsentParams array{consent?: 'granted'|'withdrawn', optedOut?: bool, proof?: array<string, mixed>}
 */
final class Contacts extends Resource
{
    /**
     * Create a contact.
     *
     * @param ContactCreateParams $params
     * @return Contact
     */
    public function create(array $params): array
    {
        /** @var Contact $answer */
        $answer = $this->http->request('POST', '/v1/contacts', [], self::body($params, 'fields'));

        return $answer;
    }

    /**
     * One page of contacts, newest first. With `erased` true: only the people whose data was erased.
     *
     * @param ContactListParams $params
     * @return ContactList
     */
    public function list(array $params = []): array
    {
        /** @var ContactList $answer */
        $answer = $this->http->request('GET', '/v1/contacts', array_map([Http::class, 'iso'], $params));

        return $answer;
    }

    /**
     * Every contact, page after page.
     *
     * @param ContactListParams $params
     * @return \Generator<int, Contact, mixed, void>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        /** @var \Generator<int, Contact, mixed, void> */
        return $this->autoPage('/v1/contacts', $params, 'createdAt');
    }

    /**
     * A contact.
     *
     * @return Contact
     */
    public function get(string $contactId): array
    {
        /** @var Contact $answer */
        $answer = $this->http->request('GET', '/v1/contacts/' . self::id($contactId));

        return $answer;
    }

    /**
     * Change what you give. In `fields`, null removes a field and the others stay as they are.
     *
     * @param ContactUpdateParams $params
     * @return Contact
     */
    public function update(string $contactId, array $params): array
    {
        /** @var Contact $answer */
        $answer = $this->http->request('PATCH', '/v1/contacts/' . self::id($contactId), [], self::body($params, 'fields'));

        return $answer;
    }

    /**
     * Ask to erase a person's data. It is done within minutes: the event contact.erased says when.
     *
     * @return ContactErase
     */
    public function delete(string $contactId): array
    {
        /** @var ContactErase $answer */
        $answer = $this->http->request('DELETE', '/v1/contacts/' . self::id($contactId));

        return $answer;
    }

    /**
     * Record consent or an opt-out.
     *
     * @param ConsentParams $params
     * @return Contact
     */
    public function setConsent(string $contactId, array $params): array
    {
        /** @var Contact $answer */
        $answer = $this->http->request('POST', '/v1/contacts/' . self::id($contactId) . '/consent', [], self::body($params, 'proof'));

        return $answer;
    }
}
