<?php

declare(strict_types=1);

namespace Toutye;

/**
 * Models of the Toutye API, generated from its OpenAPI description (component schemas).
 * Each model is an array keyed by the API's own field names; import a shape with
 * `@phpstan-import-type Message from Types`. Times are ISO 8601 strings; money is an
 * integer count of micros (1,000,000 = 1 unit of the wallet currency).
 *
 * @phpstan-type ErrorBody array{error: array{code: string, message: string, field?: string}}
 * @phpstan-type Message array{id: string, conversationId: string|null, contactId: string|null, from: string, to: string|null, direction: string, type: string, content: array<string, mixed>|null, status: string, error: array{code: string, message: string|null}|null, category: string|null, priceMicros: int|null, source: string, clientRef: string|null, scheduledAt: string|null, sentAt: string|null, deliveredAt: string|null, readAt: string|null, failedAt: string|null, erasedAt: string|null, createdAt: string}
 * @phpstan-type MessageList array{data: list<Message>, hasMore: bool}
 * @phpstan-type BatchResult array{index: int, ok: true, message: Message}|array{index: int, ok: false, error: array{code: string, message: string, field?: string}}
 * @phpstan-type BatchAnswer array{accepted: int, refused: int, results: list<BatchResult>}
 * @phpstan-type Contact array{id: string, phone: string, name: string|null, email: string|null, language: string|null, country: string|null, fields: array<string, string>, tags: list<string>, consent: string, optedOut: bool, restricted: bool, lastSeenAt: string|null, createdAt: string, updatedAt: string}
 * @phpstan-type ContactList array{data: list<Contact>, hasMore: bool}
 * @phpstan-type ContactErase array{id: string, erase: 'requested', requestId: string}
 * @phpstan-type Conversation array{id: string, numberId: string, contactId: string, contact: array{phone: string, name: string|null}, status: string, handler: string, assigneeId: string|null, teamId: string|null, priority: string, tags: list<string>, lastInboundAt: string|null, lastMessageAt: string|null, closedAt: string|null, createdAt: string}
 * @phpstan-type ConversationList array{data: list<Conversation>, hasMore: bool}
 * @phpstan-type ConversationWithMessages array{id: string, numberId: string, contactId: string, contact: array{phone: string, name: string|null}, status: string, handler: string, assigneeId: string|null, teamId: string|null, priority: string, tags: list<string>, lastInboundAt: string|null, lastMessageAt: string|null, closedAt: string|null, createdAt: string, messages: list<Message>}
 * @phpstan-type Template array{id: string, name: string, language: string, category: string, components: list<array<string, mixed>>, status: string, rejectedReason: string|null, quality: string|null, createdAt: string, updatedAt: string}
 * @phpstan-type TemplateList array{data: list<Template>}
 * @phpstan-type Deleted array{id: string, deleted: true}
 * @phpstan-type Campaign array{id: string, name: string, numberId: string, versions: list<array{key: string, templateId: string, variables: array<string, string>, share: float|int}>, audience: array{groupIds?: list<string>, contactIds?: list<string>, importId?: string}, status: string, scheduledAt: string|null, ratePerMinute: int|null, totals: array<string, float|int>, costMicros: int, startedAt: string|null, endedAt: string|null, createdAt: string}
 * @phpstan-type CampaignList array{data: list<Campaign>}
 * @phpstan-type File array{id: string, name: string, mime: string, size: int, scan: string}
 * @phpstan-type Account array{id: string, name: string, country: string, offer: string, status: string, language: string, timezone: string, currency: string, keyMode: 'test'|'live', createdAt: string}
 * @phpstan-type Balance array{currency: string, availableMicros: int, heldMicros: int, available: string}
 * @phpstan-type PhoneNumber array{id: string, phone: string, displayName: string|null, kind: string, status: string, qualityRating: string|null, messagingLimit: string|null, paused: bool}
 * @phpstan-type NumberList array{data: list<PhoneNumber>}
 * @phpstan-type Wallet array{currency: string, availableMicros: int, heldMicros: int}
 * @phpstan-type PriceQuote array{currency: string, country: string|null, market: string|null, category: string, free: bool, priceMicros: int}
 * @phpstan-type WebhookEndpoint array{id: string, accountId: string, url: string, events: list<string>, status: string, previousValidUntil: string|null, failingSince: string|null, createdAt: string}
 * @phpstan-type WebhookEndpointCreated array{id: string, accountId: string, url: string, events: list<string>, status: string, previousValidUntil: string|null, failingSince: string|null, createdAt: string, secret: string, verified: bool, problem?: string}
 * @phpstan-type WebhookEndpointList array{data: list<WebhookEndpoint>}
 * @phpstan-type Event array{id: string, type: string, created: string, data: array<string, mixed>}
 * @phpstan-type EventList array{data: list<Event>, hasMore: bool}
 * @phpstan-type MessageReceivedData array{messageId: string, conversationId: string, from: string, type: string, content: array<string, mixed>, at: string}
 * @phpstan-type MessageReceivedEvent array{id: string, type: 'message.received', created: string, data: MessageReceivedData}
 * @phpstan-type MessageSentData array{messageId: string, conversationId: string|null, to: string|null, campaignId: string|null, at: string}
 * @phpstan-type MessageSentEvent array{id: string, type: 'message.sent', created: string, data: MessageSentData}
 * @phpstan-type MessageDeliveredData array{messageId: string, conversationId: string|null, to: string|null, campaignId: string|null, at: string}
 * @phpstan-type MessageDeliveredEvent array{id: string, type: 'message.delivered', created: string, data: MessageDeliveredData}
 * @phpstan-type MessageReadData array{messageId: string, conversationId: string|null, to: string|null, campaignId: string|null, at: string}
 * @phpstan-type MessageReadEvent array{id: string, type: 'message.read', created: string, data: MessageReadData}
 * @phpstan-type MessageFailedData array{messageId: string, conversationId: string|null, to: string|null, campaignId: string|null, at: string, error: array{code: string|null, message: string|null}}
 * @phpstan-type MessageFailedEvent array{id: string, type: 'message.failed', created: string, data: MessageFailedData}
 * @phpstan-type ConversationOpenedData array{conversationId: string, contactId: string, by: string|null}
 * @phpstan-type ConversationOpenedEvent array{id: string, type: 'conversation.opened', created: string, data: ConversationOpenedData}
 * @phpstan-type ConversationClosedData array{conversationId: string, contactId: string, by: string|null}
 * @phpstan-type ConversationClosedEvent array{id: string, type: 'conversation.closed', created: string, data: ConversationClosedData}
 * @phpstan-type ContactOptedOutData array{contactId: string, phone: string, source: string, cancelledMessageIds?: list<string>, linkId?: string}
 * @phpstan-type ContactOptedOutEvent array{id: string, type: 'contact.opted_out', created: string, data: ContactOptedOutData}
 * @phpstan-type ContactOptedInData array{contactId: string, phone: string, source: string, cancelledMessageIds?: list<string>, linkId?: string}
 * @phpstan-type ContactOptedInEvent array{id: string, type: 'contact.opted_in', created: string, data: ContactOptedInData}
 * @phpstan-type TemplateStatusChangedData array{templateId: string, name: string, language: string, status: string, previousStatus: string, category: string, quality: string|null, reason: string|null}
 * @phpstan-type TemplateStatusChangedEvent array{id: string, type: 'template.status_changed', created: string, data: TemplateStatusChangedData}
 * @phpstan-type CampaignFinishedData array{campaignId: string, name: string, totals: array<string, float|int>, costMicros: int}
 * @phpstan-type CampaignFinishedEvent array{id: string, type: 'campaign.finished', created: string, data: CampaignFinishedData}
 * @phpstan-type NumberStatusChangedData array{numberId: string, phone: string, status: string, event?: string|null, name?: string|null}
 * @phpstan-type NumberStatusChangedEvent array{id: string, type: 'number.status_changed', created: string, data: NumberStatusChangedData}
 * @phpstan-type NumberQualityChangedData array{numberId: string, phone: string, quality: string|null, previous?: string|null, messagingLimit: string|null, event?: string|null}
 * @phpstan-type NumberQualityChangedEvent array{id: string, type: 'number.quality_changed', created: string, data: NumberQualityChangedData}
 * @phpstan-type WalletLowBalanceData array{balanceMicros: int, thresholdMicros: int, currency: string}
 * @phpstan-type WalletLowBalanceEvent array{id: string, type: 'wallet.low_balance', created: string, data: WalletLowBalanceData}
 * @phpstan-type WalletTopUpReceivedData array{paymentId: string, amountMicros: int, currency: string, automatic: bool}
 * @phpstan-type WalletTopUpReceivedEvent array{id: string, type: 'wallet.top_up_received', created: string, data: WalletTopUpReceivedData}
 * @phpstan-type EndpointVerificationData array{challenge: string}
 * @phpstan-type EndpointVerificationEvent array{id: string, type: 'endpoint.verification', created: string, data: EndpointVerificationData}
 * @phpstan-type WebhookTestData array{message: string}
 * @phpstan-type WebhookTestEvent array{id: string, type: 'webhook.test', created: string, data: WebhookTestData}
 * @phpstan-type WebhookEvent MessageReceivedEvent|MessageSentEvent|MessageDeliveredEvent|MessageReadEvent|MessageFailedEvent|ConversationOpenedEvent|ConversationClosedEvent|ContactOptedOutEvent|ContactOptedInEvent|TemplateStatusChangedEvent|CampaignFinishedEvent|NumberStatusChangedEvent|NumberQualityChangedEvent|WalletLowBalanceEvent|WalletTopUpReceivedEvent|EndpointVerificationEvent|WebhookTestEvent
 */
final class Types
{
}
