<?php

namespace Tests\Feature;

use App\Mobile\MobileUser;
use Illuminate\Support\Facades\Crypt;
use Tests\Support\MobileSqlTestCase;

class MobileEngagementTest extends MobileSqlTestCase
{
    private array $headers;

    private string $customer;

    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('packages/core/database/migrations/2026_10_23_000002_create_mobile_engagement_tables.php'))->up();
        [$this->headers, $this->customer] = $this->account('one');
    }

    private function account(string $name): array
    {
        $id = $this->sql->table('users')->insertGetId(['name' => $name, 'email' => $name.'@example.test', 'role' => 'customer']);
        $customer = $this->sql->table('customers')->insertGetId(['user_id' => $id, 'name' => $name]);
        $user = MobileUser::findOrFail($id);

        return [['Authorization' => 'Bearer '.$user->createToken('synthetic-test', ['mobile'])->plainTextToken], (string) $customer];
    }

    private function fixture(string $name): array
    {
        $fixtures = json_decode(file_get_contents(base_path('docs/fixtures/mobile-api.json')), true)['fixtures'];
        foreach ($fixtures as $fixture) {
            if ($fixture['schema_name'] === $name && $fixture['direction'] === 'dto') {
                return $fixture['value'];
            }
        }
        foreach ($fixtures as $fixture) {
            if ($fixture['schema_name'] === $name.'Page' && $fixture['direction'] === 'response' && $fixture['variant'] === 'default') {
                return $fixture['value']['data'][0];
            }
            if ($fixture['schema_name'] === $name.'Response' && $fixture['direction'] === 'response' && $fixture['variant'] === 'default') {
                return $fixture['value']['data'];
            }
        }
        throw new \RuntimeException('Missing synthetic DTO fixture: '.$name);
    }

    private function store(string $table, string $id, array $payload, array $extra = []): void
    {
        $this->sql->table($table)->insert(array_merge(['id' => $id, 'payload' => json_encode($payload), 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00'], $extra));
    }

    public function test_inbox_is_owned_separate_expiring_and_first_read_is_stable(): void
    {
        [, $other] = $this->account('two');
        $this->store('app_inbox_messages', 'mine', $this->fixture('AppInboxMessage'), ['customer_id' => $this->customer]);
        $this->store('app_inbox_messages', 'foreign', $this->fixture('AppInboxMessage'), ['customer_id' => $other]);
        $this->store('app_inbox_messages', 'expired', $this->fixture('AppInboxMessage'), ['customer_id' => $this->customer, 'expires_at' => '2020-01-01']);
        $this->getJson('/api/v1/messages', $this->headers)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 'mine');
        $this->getJson('/api/v1/messages/foreign', $this->headers)->assertNotFound();
        $this->postJson('/api/v1/messages/expired/read', [], $this->headers)->assertNotFound();
        $first = $this->postJson('/api/v1/messages/mine/read', [], $this->headers)->assertOk()->json('data.read_at');
        $this->travel(1)->minutes();
        $this->postJson('/api/v1/messages/mine/read', [], $this->headers)->assertOk()->assertJsonPath('data.read_at', $first);
        $this->getJson('/api/v1/messages?unread_only=true', $this->headers)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/messages?unread_only=nope', $this->headers)->assertStatus(422);
    }

    public function test_cursor_filters_account_tampering_and_newer_rows_are_isolated(): void
    {
        foreach (['a', 'b', 'c'] as $id) {
            $this->store('app_inbox_messages', $id, $this->fixture('AppInboxMessage'), ['customer_id' => $this->customer]);
        }
        $page = $this->getJson('/api/v1/messages?limit=1', $this->headers)->assertOk();
        $cursor = urlencode($page->json('meta.next_cursor'));
        $this->getJson('/api/v1/messages?limit=1&cursor='.$cursor, $this->headers)->assertOk()->assertJsonPath('data.0.id', 'b')->assertJsonPath('meta.snapshot_at', $page->json('meta.snapshot_at'));
        $this->getJson('/api/v1/messages?limit=2&cursor='.$cursor, $this->headers)->assertStatus(422);
        $this->getJson('/api/v1/messages?limit=1&unread_only=true&cursor='.$cursor, $this->headers)->assertStatus(422);
        [$other] = $this->account('two');
        $this->getJson('/api/v1/messages?limit=1&cursor='.$cursor, $other)->assertStatus(422);
        $this->getJson('/api/v1/messages?cursor=tampered', $this->headers)->assertStatus(422);
    }

    public function test_device_rotation_ownership_replay_conflict_and_encryption(): void
    {
        $payload = ['installation_id' => 'phone', 'token' => 'synthetic-fcm', 'platform' => 'android', 'app_version' => '1', 'preferred_language' => 'es'];
        $headers = $this->headers + ['Idempotency-Key' => '00000000-0000-4000-8000-000000000001'];
        $first = $this->postJson('/api/v1/devices', $payload, $headers)->assertCreated();
        $this->postJson('/api/v1/devices', $payload, $headers)->assertCreated()->assertExactJson($first->json());
        $this->postJson('/api/v1/devices', array_replace($payload, ['token' => 'rotated']), $headers)->assertStatus(409);
        $stored = $this->sql->table('mobile_devices')->first();
        $this->assertSame($payload['token'], Crypt::decryptString($stored->encrypted_token));
        $this->assertStringNotContainsString($payload['token'], $first->getContent());
        [$other] = $this->account('two');
        $this->deleteJson('/api/v1/devices/'.$stored->id, [], $other)->assertNotFound();
        $this->postJson('/api/v1/devices', $payload, $other + ['Idempotency-Key' => '00000000-0000-4000-8000-000000000002'])->assertCreated();
        $this->deleteJson('/api/v1/devices/'.$stored->id, [], $this->headers)->assertNotFound();
        $this->deleteJson('/api/v1/devices/'.$stored->id, [], $other)->assertNoContent();
        $this->assertSame(0, $this->sql->table('mobile_devices')->count());
    }

    public function test_popups_quota_eligibility_and_replays(): void
    {
        $this->store('mobile_popups', 'popup', $this->fixture('Popup'), ['active' => true, 'starts_at' => '2020-01-01', 'maximum_impressions' => 1]);
        $this->store('mobile_popups', 'private', $this->fixture('Popup'), ['active' => true, 'starts_at' => '2020-01-01', 'maximum_impressions' => 1, 'customer_ids' => '["someone-else"]']);
        $this->getJson('/api/v1/campaigns/popups', $this->headers)->assertOk()->assertJsonCount(1, 'data');
        $headers = $this->headers + ['Idempotency-Key' => '00000000-0000-4000-8000-000000000001'];
        $first = $this->postJson('/api/v1/campaigns/popups/popup/impressions', ['installation_id' => 'phone'], $headers)->assertCreated();
        $this->postJson('/api/v1/campaigns/popups/popup/impressions', ['installation_id' => 'phone'], $headers)->assertCreated()->assertExactJson($first->json());
        $this->postJson('/api/v1/campaigns/popups/popup/impressions', ['installation_id' => 'phone'], $this->headers + ['Idempotency-Key' => '00000000-0000-4000-8000-000000000002'])->assertNotFound();
        $this->getJson('/api/v1/campaigns/popups', $this->headers)->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(1, $this->sql->table('mobile_popup_impressions')->count());
    }

    public function test_catalog_publication_and_holdings_ownership(): void
    {
        $this->store('mobile_products', 'product', $this->fixture('Product'), ['active' => true, 'type' => 'membership']);
        $this->store('mobile_products', 'draft', $this->fixture('Product'), ['active' => false, 'type' => 'membership']);
        $this->getJson('/api/v1/products', $this->headers)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?type=invalid', $this->headers)->assertStatus(422);
        $this->store('mobile_memberships', 'member', $this->fixture('Membership'), ['customer_id' => $this->customer]);
        $this->getJson('/api/v1/memberships/member', $this->headers)->assertOk()->assertJsonPath('data.id', 'member');
        [$other] = $this->account('two');
        $this->getJson('/api/v1/memberships/member', $other)->assertNotFound();
        $this->sql->table('mobile_products')->where('id', 'product')->update(['payload' => json_encode($this->fixture('Product') + ['secret' => 'must-not-leak'])]);
        $this->getJson('/api/v1/products', $this->headers)->assertStatus(503)->assertDontSee('must-not-leak');
    }

    public function test_loyalty_requires_policy_and_derives_balance_from_canonical_ledger(): void
    {
        $this->getJson('/api/v1/loyalty/balance', $this->headers)->assertStatus(503);
        $this->getJson('/api/v1/referrals', $this->headers)->assertStatus(503);
        $this->getJson('/api/v1/loyalty/transactions', $this->headers)->assertOk()->assertJsonCount(0, 'data');
        $policy = $this->fixture('LoyaltyBalance');
        $policy['available_points'] = 900000; // Deliberately ignored: ledger owns all points.
        $this->sql->table('mobile_loyalty_accounts')->insert(['customer_id' => $this->customer, 'payload' => json_encode($policy)]);
        foreach ([['earned', 'posted', 100], ['spent', 'posted', -20], ['pending', 'pending', 30], ['hold', 'held', 10], ['reversed', 'reversed', 900]] as [$id, $status, $points]) {
            $this->store('mobile_loyalty_transactions', $id, array_replace($this->fixture('LoyaltyTransaction'), ['status' => $status, 'points' => $points]), ['customer_id' => $this->customer]);
        }
        $this->getJson('/api/v1/loyalty/balance', $this->headers)->assertOk()->assertJsonPath('data.available_points', 70)->assertJsonPath('data.pending_points', 30)->assertJsonPath('data.held_points', 10)->assertJsonPath('data.lifetime_earned_points', 100);
    }

    public function test_promotions_packages_and_configured_referrals_use_persisted_customer_data(): void
    {
        $this->store('mobile_promotions', 'offer', $this->fixture('Promotion'), ['active' => true, 'customer_ids' => json_encode([$this->customer])]);
        $this->store('mobile_promotions', 'expired', $this->fixture('Promotion'), ['active' => true, 'ends_at' => '2020-01-01']);
        $this->store('mobile_promotions', 'future', $this->fixture('Promotion'), ['active' => true, 'starts_at' => '2099-01-01']);
        $this->getJson('/api/v1/promotions', $this->headers)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.eligible', true);
        $this->store('mobile_packages', 'package', $this->fixture('Package'), ['customer_id' => $this->customer]);
        $this->getJson('/api/v1/packages', $this->headers)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/packages/package', $this->headers)->assertOk()->assertJsonPath('data.id', 'package');
        $this->sql->table('mobile_referral_accounts')->insert(['customer_id' => $this->customer, 'payload' => json_encode($this->fixture('ReferralSummary'))]);
        $this->getJson('/api/v1/referrals', $this->headers)->assertOk()->assertJsonPath('data.registered_count', 2);
        [$other] = $this->account('two');
        $this->getJson('/api/v1/promotions', $other)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/packages/package', $other)->assertNotFound();
        $this->getJson('/api/v1/referrals', $other)->assertStatus(503);
    }

    public function test_device_and_impression_inputs_follow_contract_validation(): void
    {
        $headers = $this->headers + ['Idempotency-Key' => '00000000-0000-4000-8000-000000000001'];
        $this->postJson('/api/v1/devices', ['token' => 'value'], $headers)->assertStatus(422);
        $this->postJson('/api/v1/devices', ['token' => 'value'], [])->assertUnauthorized();
        $this->postJson('/api/v1/campaigns/popups/missing/impressions', ['installation_id' => 'phone', 'extra' => 'not-allowed'], $headers)->assertStatus(422);
        $this->postJson('/api/v1/campaigns/popups/missing/impressions', [], $headers)->assertStatus(422);
        $this->getJson('/api/v1/products?limit=101', $this->headers)->assertStatus(422);
    }

    public function test_device_opaque_strings_and_empty_app_version_are_preserved(): void
    {
        $headers = $this->headers + ['Idempotency-Key' => 'arbitrary-intent-key-allowed'];
        $data = ['token' => ' opaque-token ', 'platform' => 'android', 'installation_id' => 'phone', 'app_version' => '', 'preferred_language' => 'en'];
        $this->postJson('/api/v1/devices', $data, $headers)->assertCreated();
        $device = $this->sql->table('mobile_devices')->first();
        $this->assertSame(' opaque-token ', Crypt::decryptString($device->encrypted_token));
        $this->assertSame('', $device->app_version);
        $data['app_version'] = null;
        $this->postJson('/api/v1/devices', $data, $headers)->assertStatus(422);
    }
}
