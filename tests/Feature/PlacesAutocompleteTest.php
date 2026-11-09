<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\Support\MobileSqlTestCase;

final class PlacesAutocompleteTest extends MobileSqlTestCase
{
    private function token(): string
    {
        return $this->postJson('/api/v1/auth/register', [
            'name' => 'Test customer', 'email' => 'places@example.test',
            'password' => 'Test-password-123!', 'preferred_language' => 'en',
        ])->assertCreated()->json('data.access_token');
    }

    public function test_customer_receives_only_prediction_fields(): void
    {
        config(['mobile.google_places_key' => 'synthetic-secret']);
        Http::fake(['places.googleapis.com/*' => Http::response(['suggestions' => [
            ['placePrediction' => ['placeId' => 'place-1', 'text' => ['text' => 'Example address'], 'other' => 'not returned']],
            ['placePrediction' => ['placeId' => 17]],
        ]])]);
        $token = $this->token();
        $this->getJson('/api/v1/places/autocomplete?input=Example&language=es', ['Authorization' => 'Bearer '.$token])
            ->assertOk()->assertJsonPath('data.0.place_id', 'place-1')->assertJsonPath('data.0.address', 'Example address')
            ->assertJsonCount(1, 'data')->assertDontSee('synthetic-secret')->assertDontSee('not returned');
        Http::assertSent(fn ($request) => $request->url() === 'https://places.googleapis.com/v1/places:autocomplete'
            && $request['languageCode'] === 'es' && $request['input'] === 'Example');
    }

    public function test_requires_auth_and_validates_before_calling_provider(): void
    {
        Http::fake();
        $this->getJson('/api/v1/places/autocomplete?input=LA&language=en')->assertUnauthorized();
        $token = $this->token();
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/v1/places/autocomplete?input=X&language=en', $headers)->assertUnprocessable();
        $this->getJson('/api/v1/places/autocomplete?input=LA&language=fr', $headers)->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_provider_failure_and_missing_key_return_safe_error(): void
    {
        $token = $this->token();
        $headers = ['Authorization' => 'Bearer '.$token];
        config(['mobile.google_places_key' => null]);
        Http::fake(['places.googleapis.com/*' => Http::response(['message' => 'secret provider details'], 403)]);
        $this->getJson('/api/v1/places/autocomplete?input=LA&language=en', $headers)
            ->assertStatus(503)->assertJsonPath('error.code', 'integration_unavailable');
        Http::assertNothingSent();
        config(['mobile.google_places_key' => 'synthetic-secret']);
        $this->getJson('/api/v1/places/autocomplete?input=LA&language=en', $headers)
            ->assertStatus(503)->assertDontSee('synthetic-secret')->assertDontSee('secret provider details');
    }

    public function test_customer_rate_limit_stops_further_provider_calls(): void
    {
        config(['mobile.google_places_key' => 'synthetic-secret']);
        Http::fake(['places.googleapis.com/*' => Http::response(['suggestions' => []])]);
        $token = $this->token();
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/v1/places/autocomplete?input=LA&language=en', ['Authorization' => 'Bearer '.$token])->assertOk();
        }
        $this->getJson('/api/v1/places/autocomplete?input=LA&language=en', ['Authorization' => 'Bearer '.$token])
            ->assertStatus(429)->assertHeader('Retry-After');
        Http::assertSentCount(30);
    }
}
