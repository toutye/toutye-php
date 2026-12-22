# Toutye for PHP

The official library for the [Toutye API](https://api.toutye.com/openapi.json): send and receive
WhatsApp messages, manage contacts, templates and campaigns, and check webhooks. PHP 8.1 or
later, on Guzzle (or any PSR-18 client). Every answer has a PHPStan/Psalm array shape.

## Install

```sh
composer require toutye/toutye-php
```

## Send a text

```php
use Toutye\Toutye;

$toutye = new Toutye(getenv('TOUTYE_API_KEY')); // new Toutye() reads TOUTYE_API_KEY too

$message = $toutye->messages->send([
    'from' => 'num_...', // the id of your number ($toutye->numbers->list())
    'to' => '+2250700000000',
    'type' => 'text',
    'text' => ['body' => 'Your order is ready.'],
]);
echo $message['id'], ' ', $message['status']; // msg_... queued

$later = $toutye->messages->get($message['id']); // sent, delivered, read or failed
```

WhatsApp lets you send free text only within 24 hours of the person's last message. Outside that
window, send an approved template.

Parameters and answers are arrays keyed by the API's own field names. Shapes are in
`Toutye\Types` (`@phpstan-import-type Message from \Toutye\Types`).

## Send a template

```php
$toutye->messages->send([
    'from' => 'num_...',
    'to' => '+2250700000000',
    'type' => 'template',
    'template' => ['name' => 'order_ready', 'language' => 'fr', 'parameters' => ['Awa', 'A-1042']],
]);
```

## Lists

A list call returns one page, newest first: `['data' => [...], 'hasMore' => ...]`. While
`hasMore` is true, ask for the next page with `before` (the `createdAt` of the last item you have)
and `beforeId` (its `id`); events use their `created` time. `listAutoPaging` is a Generator over
every page:

```php
$page = $toutye->messages->list(['limit' => 50, 'direction' => 'in']);

foreach ($toutye->messages->listAutoPaging(['direction' => 'in']) as $m) {
    echo $m['id'], ' ', $m['status'], "\n";
}
```

Numbers and webhook endpoints are not paged: their `listAutoPaging` makes one call. A conversation
from `conversations->get` holds its latest messages; when its `hasMore` is true, ask for the older
ones with `messages->list` and `conversationId`, `before` and `beforeId`, from the first message you
have.

## Check a webhook

Toutye signs each delivery. Pass the raw body, exactly as received, with the headers and your
endpoint's signing secret. You get the event, or a `SignatureError`.

```php
use Toutye\SignatureError;
use Toutye\Webhook;

try {
    $event = Webhook::verify(file_get_contents('php://input'), getallheaders(), getenv('TOUTYE_WEBHOOK_SECRET'));
} catch (SignatureError $e) {
    http_response_code(400);
    exit;
}
if ($event['type'] === 'endpoint.verification') {
    echo $event['data']['challenge'];
    exit;
}
if ($event['type'] === 'message.delivered') {
    error_log($event['data']['messageId']);
}
http_response_code(200);
```

With PSR-7, pass `(string) $request->getBody()` and `$request->getHeaders()`.

When you add the address or press Verify, Toutye posts `endpoint.verification`: answer 200 with its
`challenge`, as above, or the address stays unverified and gets no events.

The check: `Toutye-Timestamp` is Unix seconds; `Toutye-Signature` is `v1=<hex>`, or several
separated by commas while a secret change overlaps; hex is HMAC-SHA256 of
`<timestamp>.<raw body>` with the secret. A timestamp more than `$tolerance` seconds (default
300) from now is refused. Event ids repeat when a delivery is retried: skip ids you have seen. An
event of a type this version does not know is returned as it came. On `contact.erased`, erase your
own copy of that person too.

## Errors

Every error is a `Toutye\ToutyeError` with `status`, `errorCode` (the API's stable code; build on
it), `getMessage()` (the API's own words), `field` and `requestId` (the answer's `X-Request-Id`:
quote it to Toutye support). (`errorCode`, because PHP's
own `getCode()` is an integer.)

| Status | Class |
| --- | --- |
| 400, 422 | `ValidationError` |
| 401 | `AuthenticationError` |
| 403 | `PermissionError` |
| 404 | `NotFoundError` |
| 409 | `ConflictError` |
| 429 | `RateLimitError` (with `retryAfter`, seconds) |
| 5xx | `ServerError` |
| no answer | `ConnectionError` |
| other (402 wallet empty, 413 file too big) | `ToutyeError` |

```php
use Toutye\NotFoundError;
use Toutye\ToutyeError;

try {
    $toutye->messages->get('msg_missing');
} catch (NotFoundError $e) {
    echo "no such message\n";
} catch (ToutyeError $e) {
    echo $e->status, ' ', $e->errorCode, ' ', $e->getMessage(), "\n";
}
```

## Retries and sending once

The library retries a 429 (after its `Retry-After`), a 5xx and a connection error, waiting 0.5 s,
then 1 s, 2 s ... (at most 8 s), up to `maxRetries` times. It retries only calls that cannot act
twice: GET, DELETE, and POSTs that carry an `Idempotency-Key`. `messages->send` and
`messages->sendBatch` add a random key when you give none, so a retry never sends twice. A batch's
key covers each message by its place in the list; a message may also carry its own
`idempotencyKey`. Give your own key to make your retries safe too:

```php
$toutye->messages->send($params, ['idempotencyKey' => 'order-1042']);
```

## Options

```php
$toutye = new Toutye('your key', [
    'baseUrl' => 'https://api.toutye.com', // the default
    'timeout' => 30,                       // seconds per attempt (built-in Guzzle client)
    'maxRetries' => 2,
    'httpClient' => $anyPsr18Client,       // default: Guzzle
]);
```

A `tt_live_` key sends real messages; a `tt_test_` key only reaches your test phones.

Money is an integer count of micros (1,000,000 micros = 1 unit of your wallet currency). Times
are ISO 8601 strings; where you pass a time you may also pass a `DateTimeInterface`.

## Files

```php
$file = $toutye->files->upload(file_get_contents('menu.pdf'), 'menu.pdf');
$toutye->messages->send(['to' => $to, 'type' => 'document', 'document' => ['fileId' => $file['id'], 'filename' => 'menu.pdf']]);
```

The bytes (a string or a PSR-7 stream) are the request body, with the file's type as
`Content-Type` (given, or guessed from the name).

## Example

`examples/send.php` sends a real text and waits for it to be delivered:

```sh
TOUTYE_API_KEY=... TOUTYE_TO=+15550001111 php examples/send.php
```

## Licence

MIT
