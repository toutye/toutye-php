<?php

declare(strict_types=1);

namespace Toutye\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Toutye\AuthenticationError;
use Toutye\ConflictError;
use Toutye\ConnectionError;
use Toutye\NotFoundError;
use Toutye\PermissionError;
use Toutye\RateLimitError;
use Toutye\ServerError;
use Toutye\Toutye;
use Toutye\ToutyeError;
use Toutye\ValidationError;

final class ClientTest extends TestCase
{
    private const UUID = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    private static function down(): ConnectException
    {
        return new ConnectException('connection refused', new Request('GET', 'https://api.example.test'));
    }

    public function testKeyFromEnvironment(): void
    {
        $saved = getenv('TOUTYE_API_KEY');
        try {
            putenv('TOUTYE_API_KEY=tt_env');
            $c = new Toutye();
            self::assertSame('https://api.toutye.com', $c->baseUrl());
            self::assertSame(30.0, $c->timeout());
            self::assertSame(2, $c->maxRetries());
            putenv('TOUTYE_API_KEY');
            $this->expectException(ToutyeError::class);
            new Toutye();
        } finally {
            putenv($saved === false ? 'TOUTYE_API_KEY' : 'TOUTYE_API_KEY=' . $saved);
        }
    }

    public function testSendBuildsTheRequest(): void
    {
        $f = new Fake(Fake::json(202, Fake::message()));
        $m = $f->client()->messages->send(['from' => 'num_1', 'to' => '+15550001111', 'type' => 'text', 'text' => ['body' => 'hi']]);
        self::assertSame('msg_1', $m['id']);
        $r = $f->request(0);
        self::assertSame('POST', $r->getMethod());
        self::assertSame('https://api.example.test/v1/messages', (string) $r->getUri());
        self::assertSame('Bearer tt_test_123', $r->getHeaderLine('Authorization'));
        self::assertSame('toutye-php/' . Toutye::VERSION, $r->getHeaderLine('User-Agent'));
        self::assertSame('application/json', $r->getHeaderLine('Content-Type'));
        $key = $r->getHeaderLine('Idempotency-Key');
        self::assertMatchesRegularExpression(self::UUID, $key);
        self::assertSame(['from' => 'num_1', 'to' => '+15550001111', 'type' => 'text', 'text' => ['body' => 'hi'], 'idempotencyKey' => $key], $f->body(0));
    }

    public function testSendKeepsTheCallersKey(): void
    {
        $f = new Fake(Fake::json(202, Fake::message()), Fake::json(202, Fake::message()));
        $c = $f->client();
        $c->messages->send(['to' => '+1', 'type' => 'text', 'text' => ['body' => 'a']], ['idempotencyKey' => 'order-42']);
        $c->messages->send(['to' => '+1', 'type' => 'text', 'text' => ['body' => 'a'], 'idempotencyKey' => 'order-43']);
        self::assertSame('order-42', $f->request(0)->getHeaderLine('Idempotency-Key'));
        self::assertSame('order-43', $f->request(1)->getHeaderLine('Idempotency-Key'));
    }

    public function testOneKeyCoversABatch(): void
    {
        $answer = ['accepted' => 2, 'refused' => 0, 'results' => []];
        $f = new Fake(Fake::json(200, $answer), Fake::json(200, $answer));
        $c = $f->client();
        $c->messages->sendBatch([
            ['to' => '+1', 'type' => 'text', 'text' => ['body' => 'a']],
            ['to' => '+2', 'type' => 'text', 'text' => ['body' => 'b'], 'idempotencyKey' => 'mine'],
        ]);
        $c->messages->sendBatch([['to' => '+1', 'type' => 'text', 'text' => ['body' => 'a']]], ['idempotencyKey' => 'monday']);
        self::assertMatchesRegularExpression(self::UUID, $f->request(0)->getHeaderLine('Idempotency-Key'));
        self::assertSame(['messages' => [
            ['to' => '+1', 'type' => 'text', 'text' => ['body' => 'a']],
            ['to' => '+2', 'type' => 'text', 'text' => ['body' => 'b'], 'idempotencyKey' => 'mine'],
        ]], $f->body(0));
        self::assertSame('monday', $f->request(1)->getHeaderLine('Idempotency-Key'));
        self::assertSame(['messages' => [['to' => '+1', 'type' => 'text', 'text' => ['body' => 'a']]]], $f->body(1));
    }

    public function testTimesInsideAMessage(): void
    {
        $f = new Fake(Fake::json(200, []));
        $at = new \DateTimeImmutable('2026-12-09T12:00:00+02:00');
        $f->client()->messages->send(['type' => 'text', 'scheduledAt' => $at, 'consent' => ['note' => 'n', 'at' => $at], 'idempotencyKey' => 'k']);
        $utc = '2026-12-09T10:00:00.000Z';
        self::assertSame(['type' => 'text', 'scheduledAt' => $utc, 'consent' => ['note' => 'n', 'at' => $utc], 'idempotencyKey' => 'k'], $f->body(0));
    }

    public function testAnEmptyMapIsAnObject(): void
    {
        $f = new Fake(Fake::json(200, []), Fake::json(200, []));
        $c = $f->client();
        $c->contacts->create(['phone' => '+1', 'fields' => [], 'tags' => []]);
        $c->campaigns->create(['name' => 'x', 'numberId' => 'n', 'templateId' => 't', 'variables' => [], 'audience' => ['contactIds' => ['c']]]);
        self::assertSame('{"phone":"+1","fields":{},"tags":[]}', (string) $f->request(0)->getBody());
        self::assertStringContainsString('"variables":{}', (string) $f->request(1)->getBody());
    }

    public function testQueriesPathsAndDates(): void
    {
        $f = new Fake(Fake::json(200, ['data' => []]), Fake::json(200, []), Fake::json(200, Fake::message()), Fake::json(200, []));
        $c = $f->client();
        $c->messages->list(['limit' => 5, 'before' => new \DateTimeImmutable('2026-12-01T01:00:00+01:00'), 'conversationId' => 'cnv_1']);
        $c->pricing->quote(['to' => '+15550001111', 'category' => 'service', 'inServiceWindow' => true]);
        $c->messages->get('msg/1');
        $c->conversations->handover('v');
        self::assertSame('limit=5&before=2026-12-01T00%3A00%3A00.000Z&conversationId=cnv_1', $f->request(0)->getUri()->getQuery());
        self::assertSame('to=%2B15550001111&category=service&inServiceWindow=true', $f->request(1)->getUri()->getQuery());
        self::assertSame('/v1/messages/msg%2F1', $f->request(2)->getUri()->getPath());
        self::assertSame('{}', (string) $f->request(3)->getBody());
    }

    public function testEveryOperationMethodAndPath(): void
    {
        $f = new Fake(...array_fill(0, 34, Fake::json(200, [])));
        $c = $f->client();
        $c->messages->cancel('m');
        $c->messages->erase('m');
        $c->contacts->create(['phone' => '+1', 'tags' => ['vip']]);
        $c->contacts->list(['tag' => 'vip', 'erased' => true]);
        $c->contacts->get('c');
        $c->contacts->update('c', ['name' => 'Awa', 'fields' => ['shoe' => null]]);
        $c->contacts->delete('c');
        $c->contacts->setConsent('c', ['consent' => 'granted', 'optedOut' => false]);
        $c->conversations->list(['status' => 'open', 'numberId' => 'n']);
        $c->conversations->get('v', ['limit' => 3]);
        $c->conversations->close('v');
        $c->conversations->handover('v', ['reason' => 'asks for a person']);
        $c->templates->create(['numberId' => 'n', 'name' => 'hello', 'language' => 'en', 'category' => 'utility', 'components' => []]);
        $c->templates->list(['status' => 'approved']);
        $c->templates->get('t');
        $c->templates->delete('t');
        $c->campaigns->create(['name' => 'x', 'numberId' => 'n', 'templateId' => 't', 'audience' => ['contactIds' => ['c']]]);
        $c->campaigns->list();
        $c->campaigns->get('k');
        $c->campaigns->launch('k');
        $c->campaigns->pause('k');
        $c->campaigns->cancel('k');
        $c->files->upload("\x01\x02", 'menu.pdf');
        $c->account->get();
        $c->account->balance();
        $c->numbers->list();
        $c->wallet->get();
        $c->webhookEndpoints->create(['url' => 'https://example.test/hook', 'events' => ['*']]);
        $c->webhookEndpoints->list();
        $c->webhookEndpoints->verify('w');
        $c->webhookEndpoints->delete('w');
        $c->events->list(['type' => 'message.delivered']);
        $c->messages->list();
        $c->pricing->quote(['to' => '+1', 'category' => 'marketing']);
        $got = array_map(static function (array $h): string {
            $u = $h['request']->getUri();

            return $h['request']->getMethod() . ' ' . $u->getPath() . ($u->getQuery() !== '' ? '?' . $u->getQuery() : '');
        }, $f->history);
        self::assertSame([
            'POST /v1/messages/m/cancel',
            'DELETE /v1/messages/m',
            'POST /v1/contacts',
            'GET /v1/contacts?tag=vip&erased=true',
            'GET /v1/contacts/c',
            'PATCH /v1/contacts/c',
            'DELETE /v1/contacts/c',
            'POST /v1/contacts/c/consent',
            'GET /v1/conversations?status=open&numberId=n',
            'GET /v1/conversations/v?limit=3',
            'POST /v1/conversations/v/close',
            'POST /v1/conversations/v/handover',
            'POST /v1/templates',
            'GET /v1/templates?status=approved',
            'GET /v1/templates/t',
            'DELETE /v1/templates/t',
            'POST /v1/campaigns',
            'GET /v1/campaigns',
            'GET /v1/campaigns/k',
            'POST /v1/campaigns/k/launch',
            'POST /v1/campaigns/k/pause',
            'POST /v1/campaigns/k/cancel',
            'POST /v1/files?name=menu.pdf',
            'GET /v1/account',
            'GET /v1/account/balance',
            'GET /v1/numbers',
            'GET /v1/wallet',
            'POST /v1/webhook-endpoints',
            'GET /v1/webhook-endpoints',
            'POST /v1/webhook-endpoints/w/verify',
            'DELETE /v1/webhook-endpoints/w',
            'GET /v1/events?type=message.delivered',
            'GET /v1/messages',
            'GET /v1/pricing/quote?to=%2B1&category=marketing',
        ], $got);
        self::assertSame(['phone' => '+1', 'tags' => ['vip']], $f->body(2));
        self::assertSame(['name' => 'Awa', 'fields' => ['shoe' => null]], $f->body(5));
        self::assertSame(['consent' => 'granted', 'optedOut' => false], $f->body(7));
        self::assertSame(['reason' => 'asks for a person'], $f->body(11));
    }

    public function testUploadSendsRawBytesWithTheType(): void
    {
        $f = new Fake(Fake::json(201, ['id' => 'fil_1']), Fake::json(201, ['id' => 'fil_2']), Fake::json(201, ['id' => 'fil_3']));
        $c = $f->client();
        $c->files->upload("\xff\xd8", 'photo.JPG');
        $c->files->upload('x', 'note');
        $c->files->upload('x', 'data.bin', 'application/pdf');
        self::assertSame('image/jpeg', $f->request(0)->getHeaderLine('Content-Type'));
        self::assertSame("\xff\xd8", (string) $f->request(0)->getBody());
        self::assertSame('application/octet-stream', $f->request(1)->getHeaderLine('Content-Type'));
        self::assertSame('application/pdf', $f->request(2)->getHeaderLine('Content-Type'));
    }

    /** @return list<array{int, class-string<ToutyeError>}> */
    public static function statuses(): array
    {
        return [
            [400, ValidationError::class],
            [422, ValidationError::class],
            [401, AuthenticationError::class],
            [403, PermissionError::class],
            [404, NotFoundError::class],
            [409, ConflictError::class],
            [402, ToutyeError::class],
        ];
    }

    /** @param class-string<ToutyeError> $class */
    #[DataProvider('statuses')]
    public function testErrorMapping(int $status, string $class): void
    {
        $f = new Fake(Fake::json($status, ['error' => ['code' => 'some_code', 'message' => 'Plain words.', 'field' => 'to']], ['X-Request-Id' => 'req_9']));
        try {
            $f->client()->contacts->create(['phone' => '+1']);
            self::fail('no error');
        } catch (ToutyeError $e) {
            self::assertSame($class, $e::class);
            self::assertSame([$status, 'some_code', 'Plain words.', 'to', 'req_9'], [$e->status, $e->errorCode, $e->getMessage(), $e->field, $e->requestId]);
        }
    }

    public function testRateLimitAndServerErrors(): void
    {
        $f = new Fake(
            Fake::json(429, ['error' => ['code' => 'rate_limited', 'message' => 'Too many.']], ['Retry-After' => '7']),
            Fake::json(503, ['error' => ['code' => 'sending_stopped', 'message' => 'Paused.']]),
        );
        $c = $f->client();
        try {
            $c->contacts->create(['phone' => '+1']);
            self::fail('no error');
        } catch (RateLimitError $e) {
            self::assertSame(7.0, $e->retryAfter);
        }
        $this->expectException(ServerError::class);
        $this->expectExceptionMessage('Paused.');
        $c->contacts->create(['phone' => '+1']);
    }

    public function testBodyThatIsNotJson(): void
    {
        $f = new Fake(new Response(502, [], 'Bad Gateway'));
        try {
            $f->client()->contacts->create(['phone' => '+1']);
            self::fail('no error');
        } catch (ServerError $e) {
            self::assertSame('Bad Gateway', $e->getMessage());
            self::assertNull($e->errorCode);
        }
    }

    public function testNetworkFailure(): void
    {
        $f = new Fake(self::down());
        try {
            $f->client()->contacts->create(['phone' => '+1']);
            self::fail('no error');
        } catch (ConnectionError $e) {
            self::assertNull($e->status);
        }
    }

    public function testRetriesAGetOn5xxAndConnectionErrors(): void
    {
        $f = new Fake(Fake::err(500), self::down(), Fake::json(200, ['data' => []]));
        $f->client()->numbers->list();
        self::assertCount(3, $f->history);
        self::assertCount(2, $f->waits);
        self::assertTrue($f->waits[0] >= 0.375 && $f->waits[0] <= 0.5);
        self::assertTrue($f->waits[1] >= 0.75 && $f->waits[1] <= 1.0);
    }

    public function testHonoursRetryAfter(): void
    {
        $f = new Fake(Fake::err(429, ['Retry-After' => '3']), Fake::json(200, []));
        $f->client()->account->get();
        self::assertSame([3.0], $f->waits);
    }

    public function testGivesUpAfterMaxRetries(): void
    {
        $f = new Fake(Fake::err(502), Fake::err(503), Fake::err(504));
        try {
            $f->client()->account->get();
            self::fail('no error');
        } catch (ServerError) {
            self::assertCount(3, $f->history);
        }
    }

    public function testRetriesASendWithTheSameKey(): void
    {
        $f = new Fake(Fake::err(503), self::down(), Fake::json(202, Fake::message()));
        $f->client()->messages->send(['to' => '+1', 'type' => 'text', 'text' => ['body' => 'once']]);
        self::assertCount(3, $f->history);
        $keys = array_unique(array_map(static fn (array $h): string => $h['request']->getHeaderLine('Idempotency-Key'), $f->history));
        self::assertCount(1, $keys);
        /** @var array{idempotencyKey: string} $last */
        $last = $f->body(2);
        self::assertSame($keys[0], $last['idempotencyKey']);
    }

    public function testNoRetryForAPostWithoutKey(): void
    {
        $f = new Fake(Fake::err(500));
        try {
            $f->client()->contacts->create(['phone' => '+1']);
            self::fail('no error');
        } catch (ServerError) {
        }
        $g = new Fake(self::down());
        try {
            $g->client()->campaigns->launch('k');
            self::fail('no error');
        } catch (ConnectionError) {
        }
        self::assertCount(1, $f->history);
        self::assertCount(1, $g->history);
    }

    public function testNoRetryFor4xx(): void
    {
        $f = new Fake(Fake::err(404));
        try {
            $f->client()->messages->get('nope');
            self::fail('no error');
        } catch (NotFoundError) {
            self::assertCount(1, $f->history);
        }
    }

    /** @return list<string> */
    private static function queries(Fake $f): array
    {
        return array_map(static fn (array $h): string => $h['request']->getUri()->getQuery(), $f->history);
    }

    /** @return list<string> */
    private static function ids(\Generator $items): array
    {
        $ids = [];
        foreach ($items as $item) {
            /** @var array{id: string} $item */
            $ids[] = $item['id'];
        }

        return $ids;
    }

    public function testPagingFollowsHasMore(): void
    {
        $f = new Fake(
            Fake::json(200, ['data' => [Fake::message(['id' => 'a', 'createdAt' => '2026-12-09T10:00:03.000Z']), Fake::message(['id' => 'b', 'createdAt' => '2026-12-09T10:00:02.000Z'])], 'hasMore' => true]),
            Fake::json(200, ['data' => [Fake::message(['id' => 'c', 'createdAt' => '2026-12-09T10:00:01.000Z'])], 'hasMore' => false]),
        );
        self::assertSame(['a', 'b', 'c'], self::ids($f->client()->messages->listAutoPaging(['direction' => 'out'])));
        self::assertSame(['direction=out', 'direction=out&before=2026-12-09T10%3A00%3A02.000Z&beforeId=b'], self::queries($f));
    }

    public function testPagingContinuesAfterAShortPageWhileHasMore(): void
    {
        $f = new Fake(
            Fake::json(200, ['data' => [Fake::message(['id' => 'a'])], 'hasMore' => true]),
            Fake::json(200, ['data' => [Fake::message(['id' => 'b', 'createdAt' => '2026-12-09T09:00:00.000Z'])], 'hasMore' => false]),
        );
        self::assertSame(['a', 'b'], self::ids($f->client()->messages->listAutoPaging(['limit' => 5])));
        self::assertSame(['limit=5', 'limit=5&before=2026-12-09T10%3A00%3A00.000Z&beforeId=a'], self::queries($f));
    }

    public function testPagingStopsOnHasMoreFalseWithALimitAboveTheServerMax(): void
    {
        $f = new Fake(Fake::json(200, ['data' => [Fake::message(['id' => 'a']), Fake::message(['id' => 'b'])], 'hasMore' => false]));
        self::assertSame(['a', 'b'], self::ids($f->client()->messages->listAutoPaging(['limit' => 1000])));
        self::assertCount(1, $f->history);
    }

    public function testPagingEventsByCreatedAndId(): void
    {
        $f = new Fake(
            Fake::json(200, ['data' => [['id' => 'e1', 'type' => 'message.sent', 'created' => '2026-12-09T10:00:00.000Z', 'data' => []]], 'hasMore' => true]),
            Fake::json(200, ['data' => [], 'hasMore' => false]),
        );
        self::assertSame(['e1'], self::ids($f->client()->events->listAutoPaging()));
        self::assertSame('before=2026-12-09T10%3A00%3A00.000Z&beforeId=e1', $f->request(1)->getUri()->getQuery());
    }

    public function testPagingThroughItemsMadeInTheSameInstant(): void
    {
        $at = '2026-12-09T10:00:00.000Z';
        $f = new Fake(
            Fake::json(200, ['data' => [Fake::message(['id' => 'm3', 'createdAt' => $at]), Fake::message(['id' => 'm2', 'createdAt' => $at])], 'hasMore' => true]),
            Fake::json(200, ['data' => [Fake::message(['id' => 'm1', 'createdAt' => $at])], 'hasMore' => false]),
        );
        self::assertSame(['m3', 'm2', 'm1'], self::ids($f->client()->messages->listAutoPaging()));
        self::assertSame(['', 'before=2026-12-09T10%3A00%3A00.000Z&beforeId=m2'], self::queries($f));
    }

    public function testUnpagedListIsOneCall(): void
    {
        $f = new Fake(Fake::json(200, ['data' => [['id' => 'n1'], ['id' => 'n2']]]));
        $ids = [];
        foreach ($f->client()->numbers->listAutoPaging() as $n) {
            $ids[] = $n['id'];
        }
        self::assertSame(['n1', 'n2'], $ids);
        self::assertCount(1, $f->history);
    }

    public function testTemplatesAndCampaignsArePaged(): void
    {
        $at = '2026-12-09T10:00:00.000Z';
        $page = static fn (string $id, bool $more): Response => Fake::json(200, ['data' => [['id' => $id, 'createdAt' => $at]], 'hasMore' => $more]);
        $f = new Fake($page('a', true), $page('b', false), $page('a', true), $page('b', false));
        $ids = [];
        foreach ($f->client()->templates->listAutoPaging(['status' => 'approved']) as $t) {
            $ids[] = $t['id'];
        }
        foreach ($f->client()->campaigns->listAutoPaging() as $c) {
            $ids[] = $c['id'];
        }
        self::assertSame(['a', 'b', 'a', 'b'], $ids);
        self::assertSame(['status=approved', 'status=approved&before=2026-12-09T10%3A00%3A00.000Z&beforeId=a', '', 'before=2026-12-09T10%3A00%3A00.000Z&beforeId=a'], self::queries($f));
    }
}
