<?php

namespace Tests\Feature;

use App\Mobile\MobileApiException;
use App\Mobile\MobileCursor;
use App\Mobile\MobileIdempotency;
use App\Mobile\MobileResponse;
use App\Mobile\MobileUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Tests\Support\MobileSqlTestCase;

final class MobileInfrastructureTest extends MobileSqlTestCase
{
    private function customer(): MobileUser
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Test', 'email' => 'test@example.test', 'password' => 'Test-password-123!', 'preferred_language' => 'en'])->assertCreated();

        return MobileUser::first();
    }

    public function test_idempotency_replays_original_body_and_rejects_changed_payload(): void
    {
        $user = $this->customer();
        $request = Request::create('/api/v1/devices', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_IDEMPOTENCY_KEY' => 'a-valid-non-uuid-intent'], '{"one":1,"two":2}');
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
        $request->setUserResolver(fn () => $user);
        $calls = 0;
        $callback = function () use (&$calls) {
            $calls++;

            return MobileResponse::data(['id' => 'test'], 201);
        };
        $first = MobileIdempotency::run($request, 'test', $callback);
        $replay = MobileIdempotency::run($request, 'test', $callback);
        $this->assertSame(1, $calls);
        $this->assertSame($first->getContent(), $replay->getContent());
        $this->assertSame(201, $replay->getStatusCode());
        $request->json()->set('one', 3);
        try {
            MobileIdempotency::run($request, 'test', $callback);
            $this->fail('Changed payload must conflict.');
        } catch (MobileApiException $exception) {
            $this->assertSame('idempotency_conflict', $exception->errorCode);
        }
    }

    public function test_cursor_tie_order_scope_and_expiry(): void
    {
        $user = $this->customer();
        $this->sql->table('mobile_idempotency')->insert(array_map(fn ($key) => ['user_id' => $user->id, 'operation' => 'test', 'intent_key' => $key, 'request_hash' => str_repeat('a', 64), 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00'], ['one', 'two', 'three']));
        $request = Request::create('/api/v1/test?limit=2');
        $request->setUserResolver(fn () => $user);
        $this->app->instance('request', $request);
        $request->setUserResolver(fn () => $user);
        $query = $this->sql->table('mobile_idempotency');
        $serialize = fn ($row) => (string) $row->id;
        $page = MobileCursor::paginate($query, $request, $serialize, ['kind' => 'test'])->getData(true);
        $this->assertSame(['3', '2'], $page['data']);
        $request->query->set('cursor', $page['meta']['next_cursor']);
        $second = MobileCursor::paginate($query, $request, $serialize, ['kind' => 'test'])->getData(true);
        $this->assertSame(['1'], $second['data']);
        $this->assertNull($second['meta']['next_cursor']);
        try {
            MobileCursor::paginate($query, $request, $serialize, ['kind' => 'different']);
            $this->fail('Filter mismatch must fail.');
        } catch (MobileApiException $exception) {
            $this->assertSame('invalid_cursor', $exception->errorCode);
        }
        $state = json_decode(Crypt::decryptString($request->query('cursor')), true);
        $state['expires'] = time() - 1;
        $request->query->set('cursor', Crypt::encryptString(json_encode($state)));
        $this->expectException(MobileApiException::class);
        MobileCursor::paginate($query, $request, $serialize, ['kind' => 'test']);
    }
}
