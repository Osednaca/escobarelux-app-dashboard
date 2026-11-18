<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\Support\MobileSqlTestCase;

final class AssistantMessageTest extends MobileSqlTestCase
{
    private const URL = 'https://n8n.example.test/webhook/escobarelux-assistant';

    private const CONVERSATION = '6f1c2a8e-3b4d-4e5f-8a9b-0c1d2e3f4a5b';

    private array $headers = [];

    private string $customer = '';

    private function signIn(): void
    {
        $registration = $this->postJson('/api/v1/auth/register', [
            'name' => 'Valentina  Ruiz Gomez', 'email' => 'assistant@example.test',
            'password' => 'Test-password-123!', 'preferred_language' => 'es',
        ])->assertCreated();
        $this->headers = ['Authorization' => 'Bearer '.$registration->json('data.access_token')];
        $this->customer = (string) $registration->json('data.customer.id');
    }

    private function configure(?string $url = self::URL): void
    {
        config(['mobile.assistant' => ['webhook_url' => $url, 'auth_header' => 'X-Escobarelux-Assistant-Key', 'secret' => 'synthetic-assistant-secret', 'timeout' => 25]]);
    }

    private function send(array $body = [])
    {
        return $this->postJson('/api/v1/assistant/messages', $body + ['message' => '  Necesito un traslado al aeropuerto  ', 'conversation_id' => self::CONVERSATION, 'locale' => 'es'], $this->headers);
    }

    public function test_forwards_isolated_payload_with_header_and_returns_reply(): void
    {
        $this->configure();
        Http::fake([self::URL => Http::response(['reply' => '  Con gusto le ayudo.  '])]);
        $this->signIn();
        $this->send()->assertOk()->assertJsonPath('data.reply', 'Con gusto le ayudo.')
            ->assertJsonPath('data.conversation_id', self::CONVERSATION)
            ->assertDontSee('synthetic-assistant-secret')->assertDontSee('n8n.example.test');
        Http::assertSent(fn ($request) => $request->url() === self::URL && $request->method() === 'POST'
            && $request->header('X-Escobarelux-Assistant-Key') === ['synthetic-assistant-secret']
            && $request['session_id'] === 'customer-'.$this->customer.':'.self::CONVERSATION
            && $request['conversation_id'] === self::CONVERSATION && $request['message'] === 'Necesito un traslado al aeropuerto'
            && $request['locale'] === 'es' && $request['customer'] === ['id' => $this->customer, 'first_name' => 'Valentina']
            && $request['source'] === 'escobarelux-mobile' && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $request['sent_at']) === 1
            && count($request->data()) === 7);
    }

    public function test_accepts_documented_workflow_response_shapes(): void
    {
        $this->configure();
        $this->signIn();
        $cases = [[['output' => 'From output'], 'From output'], [['text' => 'From text'], 'From text'],
            [[['output' => 'From agent item']], 'From agent item'], [[['reply' => 'First'], ['reply' => 'Second']], 'First'],
            [['reply' => '', 'output' => 'Fallback output'], 'Fallback output'], [['reply' => str_repeat('a', 4100)], str_repeat('a', 4000)]];
        $sequence = Http::sequence();
        foreach ($cases as [$body]) {
            $sequence->push($body);
        }
        Http::fake([self::URL => $sequence]);
        foreach ($cases as [, $expected]) {
            $this->send()->assertOk()->assertJsonPath('data.reply', $expected);
        }
    }

    public function test_requires_authentication_and_valid_input_before_calling_workflow(): void
    {
        $this->configure();
        Http::fake();
        $this->postJson('/api/v1/assistant/messages', ['message' => 'Hi', 'conversation_id' => self::CONVERSATION, 'locale' => 'en'])
            ->assertUnauthorized()->assertJsonPath('error.code', 'unauthenticated');
        $this->signIn();
        foreach ([['message' => '   '], ['message' => str_repeat('x', 1001)], ['message' => 7], ['conversation_id' => 'not-a-uuid'], ['locale' => 'fr'], ['customer_id' => '99']] as $invalid) {
            $this->send($invalid)->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed');
        }
        $this->postJson('/api/v1/assistant/messages', ['conversation_id' => self::CONVERSATION, 'locale' => 'en'], $this->headers)
            ->assertUnprocessable()->assertJsonPath('error.code', 'validation_failed');
        Http::assertNothingSent();
    }

    public function test_unconfigured_or_insecure_workflow_is_honestly_unavailable(): void
    {
        Http::fake();
        $this->signIn();
        $this->configure(null);
        $this->send()->assertStatus(503)->assertJsonPath('error.code', 'integration_unavailable')->assertJsonPath('error.retryable', false);
        $this->getJson('/api/v1/configuration')->assertOk()->assertJsonPath('data.capabilities.ai_assistant', false);
        $this->app['env'] = 'production';
        $this->configure('http://n8n.example.test/webhook/escobarelux-assistant');
        $this->send()->assertStatus(503);
        $this->getJson('/api/v1/configuration')->assertJsonPath('data.capabilities.ai_assistant', false);
        $this->configure();
        $this->getJson('/api/v1/configuration')->assertJsonPath('data.capabilities.ai_assistant', true)
            ->assertDontSee('n8n.example.test')->assertDontSee('synthetic-assistant-secret');
        Http::assertNothingSent();
    }

    public function test_workflow_failures_return_safe_retryable_error(): void
    {
        $this->configure();
        $this->signIn();
        Http::fake([self::URL => Http::sequence()->push(['reply' => 'secret provider details'], 500)->push('')->push('plain text')
            ->push(['message' => 'Workflow was started'])->push([])->pushFailedConnection('timed out')]);
        for ($i = 0; $i < 6; $i++) {
            $this->send()->assertStatus(503)->assertJsonPath('error.code', 'integration_unavailable')->assertJsonPath('error.retryable', true)
                ->assertHeader('Retry-After', '30')->assertDontSee('secret provider details')->assertDontSee('synthetic-assistant-secret')->assertDontSee('n8n.example.test');
        }
        Http::assertSentCount(6);
    }

    public function test_omits_auth_header_without_secret_and_rate_limits_per_customer(): void
    {
        $this->configure();
        config(['mobile.assistant.secret' => null]);
        Http::fake([self::URL => Http::response(['reply' => 'Ok'])]);
        $this->signIn();
        for ($i = 0; $i < 20; $i++) {
            $this->send()->assertOk();
        }
        $this->send()->assertStatus(429)->assertJsonPath('error.code', 'rate_limited')->assertHeader('Retry-After');
        Http::assertSentCount(20);
        Http::assertNotSent(fn ($request) => $request->hasHeader('X-Escobarelux-Assistant-Key'));
    }
}
