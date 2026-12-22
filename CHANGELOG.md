# Changelog

## 1.1.0 — 2026-12-22

- New: `campaigns->cancel` stops a scheduled, running or paused campaign.
- New: `campaigns->list` and `templates->list` are paged (`limit`, `before`, `beforeId`, `hasMore`), and their
  `listAutoPaging` walks every page.
- New: `contacts->list(['erased' => true])` lists the people whose data was erased; `erasedAt` on a contact says when.
- New: `consent` on a message, and `null` in the `fields` of `contacts->update` to remove a field.
- New events: `contact.erased` and `contact.block_lifted`. Every event carries `livemode`.
- New fields: `hasMore` on a conversation, `mode` on a webhook endpoint, `stopReason` on a campaign, `username` on a
  contact, `newPeoplePerDay`, `newPeopleLeft` and `limitKnown` on a number, and `numberId` and `clientRef` on message
  events. Deleting a webhook endpoint answers with `eventsNotSent`.
- Changed types: `phone` can be `null`, as the API already sends it for a person who shares no phone.
- Fixed: `messages->sendBatch` with your own `idempotencyKey` sent the messages again when called twice: the library
  gave each message a new random key. The call's key now covers every message without a key of its own.
- Fixed: an empty `fields`, `variables` or `proof` is sent as `{}`; the API refused the `[]` sent before.
- The webhook example answers the `endpoint.verification` challenge, so an address can be verified.
- Keys are shown as they are: `tt_live_` and `tt_test_`.
- The staging address is gone from the documentation: it does not exist.

## 1.0.0 — 2026-12-09

First release: every operation of the Toutye API (messages, contacts, conversations, templates,
campaigns, files, account, numbers, wallet, pricing, webhook endpoints, events), typed array
shapes for PHPStan and Psalm, typed errors, retries with idempotency keys, auto-paging lists and
webhook signature checks.
