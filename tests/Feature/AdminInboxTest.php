<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Http\Middleware\HandleAdminInertiaRequests;
use App\Mobile\MobileUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\AdminReadSqlTestCase;

final class AdminInboxTest extends AdminReadSqlTestCase
{
    private array $customers = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sql->getSchemaBuilder()->table('users', function (Blueprint $table) {
            $table->string('name')->default('Synthetic customer');
            $table->string('email')->nullable();
            $table->string('role')->default('driver');
            $table->timestamps();
        });
        $this->sql->table('users')->insert(['id' => 41, 'role' => 'admin']);
        foreach (['2026_10_23_000004_create_mobile_auth_tables', '2026_10_23_000002_create_mobile_engagement_tables'] as $name) {
            (require base_path('packages/core/database/migrations/'.$name.'.php'))->up();
        }
        foreach ([['A', 'Ana Upcoming', 'es', true], ['B', 'Bea Lapsed', 'en', true],
            ['C', 'Carla Unregistered', 'es', false], ['D', 'Dan Recent', 'en', true]] as [$key, $name, $language, $registered]) {
            $user = $registered ? $this->sql->table('users')->insertGetId(['role' => 'customer', 'name' => $name]) : null;
            $this->customers[$key] = (string) $this->sql->table('customers')->insertGetId(['name' => $name,
                'user_id' => $user, 'preferred_language' => $language, 'email' => strtolower($key).'@example.test']);
        }
        $this->insertTrip(['customer_id' => $this->customers['A'], 'scheduled_at' => '2030-12-01 15:00:00', 'current_status' => 'scheduled']);
        $this->insertTrip(['customer_id' => $this->customers['B'], 'scheduled_at' => now()->subDays(200), 'current_status' => 'trip_complete']);
        $this->insertTrip(['customer_id' => $this->customers['D'], 'scheduled_at' => now()->subDays(10), 'current_status' => 'trip_complete']);
        $this->insertTrip(['customer_id' => $this->customers['D'], 'scheduled_at' => '2030-12-01 15:00:00', 'current_status' => 'cancelled']);
    }

    public function test_only_dashboard_administrators_can_publish_preview_or_search_customers(): void
    {
        $this->post('/admin/campaigns/inbox', $this->payload())->assertRedirect('/admin/login');
        $this->get('/admin/campaigns/inbox/customers')->assertRedirect('/admin/login');
        $this->actingAs(new CoreUser('1', 'Synthetic driver', 'driver', 'unused'), 'dashboard');
        $this->post('/admin/campaigns/inbox', $this->payload())->assertForbidden();
        $this->postJson('/admin/campaigns/inbox/audience', ['audience' => ['type' => 'all']])->assertForbidden();
        $this->get('/admin/campaigns/inbox/customers')->assertForbidden();
        $this->get('/admin/campaigns-inbox')->assertForbidden();
        $this->assertSame(0, $this->sql->table('app_inbox_messages')->count());
        Http::assertNothingSent();
    }

    public function test_preview_is_read_only_and_includes_customers_without_sessions_devices_or_accounts(): void
    {
        $this->admin();
        $before = $this->sql->table('trips')->orderBy('id')->get()->toJson();
        foreach ([[['type' => 'all'], 4, 1], [['type' => 'upcoming_trip'], 1, 0],
            [['type' => 'inactive', 'days' => 90], 2, 1], [['type' => 'inactive', 'days' => 5], 3, 1],
            [['type' => 'all', 'language' => 'es'], 2, 1],
            [['type' => 'specific', 'customer_ids' => [$this->customers['B'], $this->customers['C']]], 2, 1]] as [$spec, $count, $without]) {
            $this->postJson('/admin/campaigns/inbox/audience', ['audience' => $spec])->assertOk()
                ->assertExactJson(['customers' => $count, 'withoutAccount' => $without, 'limit' => 5000])
                ->assertHeader('Cache-Control', 'no-store, private');
        }
        $this->getJson('/admin/campaigns/inbox/customers?q=Carla')->assertOk()
            ->assertExactJson(['data' => [['id' => $this->customers['C'], 'name' => 'Carla Unregistered',
                'email' => 'c@example.test', 'phone' => null, 'preferredLanguage' => 'es', 'hasAccount' => false]]]);
        foreach (['mobile_devices', 'mobile_access_tokens', 'app_inbox_messages', 'mobile_idempotency'] as $table) {
            $this->assertSame(0, $this->sql->table($table)->count());
        }
        $this->assertSame($before, $this->sql->table('trips')->orderBy('id')->get()->toJson());
        Http::assertNothingSent();
    }

    public function test_publication_uses_the_existing_mobile_dto_ownership_read_and_expiry_flow(): void
    {
        $this->admin();
        $this->post('/admin/campaigns/inbox', $this->payload())->assertRedirect('/admin/campaigns-inbox')
            ->assertSessionHas('success', 'Mensaje publicado en 4 bandejas de clientes.');
        $this->assertSame(4, $this->sql->table('app_inbox_messages')->count());
        $this->assertSame(0, $this->sql->table('mobile_devices')->count());
        $row = $this->sql->table('app_inbox_messages')->where('customer_id', $this->customers['A'])->sole();
        $this->assertNull($row->read_at);
        $payload = json_decode($row->payload, true);
        $this->assertSame(['id', 'title', 'body', 'image_url', 'cta_label', 'deep_link', 'read_at', 'created_at', 'expires_at'], array_keys($payload));
        $this->assertSame(['version' => 1, 'screen' => 'booking', 'resource_id' => null], $payload['deep_link']);
        $this->assertSame('https://example.test/image.jpg', $payload['image_url']);
        $headers = $this->mobileHeaders('A');
        $this->getJson('/api/v1/messages', $headers)->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $row->id)->assertJsonPath('data.0.body', 'Una invitación especial para tu próximo viaje.');
        $this->getJson('/api/v1/messages/'.$row->id, $this->mobileHeaders('B'))->assertNotFound();
        $first = $this->postJson('/api/v1/messages/'.$row->id.'/read', [], $headers)->assertOk()->json('data.read_at');
        $this->travel(1)->minutes();
        $this->postJson('/api/v1/messages/'.$row->id.'/read', [], $headers)->assertOk()->assertJsonPath('data.read_at', $first);
        $this->getJson('/api/v1/messages?unread_only=true', $headers)->assertOk()->assertJsonCount(0, 'data');
        $this->sql->table('app_inbox_messages')->where('id', $row->id)->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/v1/messages/'.$row->id, $headers)->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_form_replay_is_durable_and_conflicts_use_the_actual_normalized_form_content(): void
    {
        $this->admin();
        $payload = $this->payload(['audience' => ['type' => 'specific', 'customer_ids' => [$this->customers['C'], $this->customers['A']]]]);
        $this->post('/admin/campaigns/inbox', $payload)->assertRedirect('/admin/campaigns-inbox');
        $ids = $this->sql->table('app_inbox_messages')->orderBy('id')->pluck('id')->all();
        $payload['audience']['customer_ids'] = [$this->customers['A'], $this->customers['C'], $this->customers['C']];
        $this->post('/admin/campaigns/inbox', $payload)->assertRedirect('/admin/campaigns-inbox');
        $this->assertSame($ids, $this->sql->table('app_inbox_messages')->orderBy('id')->pluck('id')->all());
        $this->post('/admin/campaigns/inbox', array_replace($payload, ['body' => 'Altered form content']))->assertSessionHasErrors('idempotency_key');
        $this->post('/admin/campaigns/inbox', array_replace($payload, ['audience' => ['type' => 'all']]))->assertSessionHasErrors('idempotency_key');
        $this->assertSame(2, $this->sql->table('app_inbox_messages')->count());
        $receipt = $this->sql->table('mobile_idempotency')->sole();
        $this->assertSame('dashboard.inbox.publish', $receipt->operation);
        $this->assertSame(['published' => 2], json_decode($receipt->response_body, true));
        $this->assertStringNotContainsString('Una invitación', json_encode($receipt));
        Http::assertNothingSent();
    }

    public function test_optional_content_and_future_utc_expiry_are_stored_without_administrative_metadata(): void
    {
        $this->admin();
        $this->post('/admin/campaigns/inbox', $this->payload(['image_url' => null, 'cta_label' => null,
            'destination_screen' => null, 'expires_at' => '2030-01-01T01:02:03.000Z',
            'audience' => ['type' => 'specific', 'customer_ids' => [$this->customers['A']]]]))->assertRedirect('/admin/campaigns-inbox');
        $row = $this->sql->table('app_inbox_messages')->sole();
        $this->assertSame('2030-01-01 01:02:03', $row->expires_at);
        $this->getJson('/api/v1/messages/'.$row->id, $this->mobileHeaders('A'))->assertOk()
            ->assertJsonPath('data.deep_link', null)->assertJsonPath('data.cta_label', null)
            ->assertJsonPath('data.image_url', null)->assertJsonPath('data.expires_at', '2030-01-01T01:02:03Z');
        Http::assertNothingSent();
    }

    public function test_validation_empty_audience_and_delivery_limit_write_nothing(): void
    {
        $this->admin();
        foreach ([['title' => str_repeat('x', 121)], ['body' => str_repeat('x', 4001)], ['confirmed' => false],
            ['image_url' => 'http://example.test/image.jpg'], ['destination_screen' => 'settings'],
            ['destination_screen' => 'trip_details', 'destination_resource_id' => null],
            ['cta_label' => null], ['expires_at' => '2020-01-01T00:00:00Z'], ['expires_at' => '2030-01-01T00:00:00-08:00'],
            ['audience' => ['type' => 'specific', 'customer_ids' => []]], ['audience' => ['type' => 'inactive']],
            ['audience' => ['type' => 'all', 'platform' => 'ios']], ['audience' => ['type' => 'all', 'language' => 'fr']]] as $invalid) {
            $this->postJson('/admin/campaigns/inbox', $this->payload($invalid))->assertStatus(422);
        }
        $this->post('/admin/campaigns/inbox', $this->payload(['audience' => ['type' => 'specific', 'customer_ids' => ['999999']]]))
            ->assertSessionHasErrors('audience');
        foreach (array_chunk(range(1, 4997), 500) as $chunk) {
            $this->sql->table('customers')->insert(array_map(fn ($i) => ['name' => 'Bulk '.$i], $chunk));
        }
        $this->post('/admin/campaigns/inbox', $this->payload())->assertSessionHasErrors('audience');
        $this->assertSame(0, $this->sql->table('app_inbox_messages')->count());
        $this->assertSame(0, $this->sql->table('mobile_idempotency')->count());
        Http::assertNothingSent();
    }

    public function test_failed_later_chunk_rolls_back_all_new_deliveries_and_receipt_preserving_existing_content(): void
    {
        $this->admin();
        $this->post('/admin/campaigns/inbox', $this->payload(['audience' => ['type' => 'specific', 'customer_ids' => [$this->customers['A']]]]))
            ->assertRedirect('/admin/campaigns-inbox');
        $before = $this->sql->table('app_inbox_messages')->get()->toJson();
        $receipts = $this->sql->table('mobile_idempotency')->get()->toJson();
        foreach (range(1, 101) as $i) {
            $last = $this->sql->table('customers')->insertGetId(['name' => 'Atomic '.$i]);
        }
        $this->sql->unprepared("CREATE TRIGGER synthetic_inbox_failure BEFORE INSERT ON app_inbox_messages WHEN NEW.customer_id = {$last} BEGIN SELECT RAISE(ABORT, 'synthetic private SQL detail'); END");
        $this->post('/admin/campaigns/inbox', $this->payload())->assertSessionHasErrors('inbox');
        $this->assertSame($before, $this->sql->table('app_inbox_messages')->get()->toJson());
        $this->assertSame($receipts, $this->sql->table('mobile_idempotency')->get()->toJson());
        Http::assertNothingSent();
    }

    public function test_admin_history_is_real_paginated_and_shows_read_expiry_and_account_state(): void
    {
        $this->admin();
        foreach (range(1, 7) as $i) {
            $this->post('/admin/campaigns/inbox', $this->payload(['title' => 'Invitation '.$i]))->assertRedirect('/admin/campaigns-inbox');
        }
        $row = $this->sql->table('app_inbox_messages')->orderByDesc('created_at')->orderByDesc('id')->first();
        $this->sql->table('app_inbox_messages')->where('id', $row->id)->update(['expires_at' => now()->subMinute()]);
        $version = app(HandleAdminInertiaRequests::class)->version(Request::create('/admin'));
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version ?? '']);
        $this->get('/admin/campaigns-inbox')->assertOk()->assertJsonPath('props.data.kind', 'inbox_messages')
            ->assertJsonPath('props.data.ready', true)->assertJsonPath('props.data.pagination.total', 28)
            ->assertJsonPath('props.data.items.0.status', 'expired')->assertJsonCount(25, 'props.data.items');
        $this->get('/admin/campaigns-inbox?page=2')->assertOk()->assertJsonCount(3, 'props.data.items')
            ->assertJsonPath('props.data.pagination.page', 2)->assertDontSee('request_hash')->assertDontSee('user_id');
        $this->get('/admin/campaigns-inbox?page=0')->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_corrupt_legacy_payload_is_unavailable_without_leaking_private_fields(): void
    {
        $this->admin();
        $this->sql->table('app_inbox_messages')->insert(['id' => 'legacy', 'customer_id' => $this->customers['A'],
            'payload' => json_encode(['private' => 'legacy-private-data']), 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/admin/campaigns-inbox')->assertStatus(503)->assertDontSee('legacy-private-data')
            ->assertDontSee('payload')->assertHeader('Cache-Control', 'no-store, private');
        $this->sql->table('app_inbox_messages')->where('id', 'legacy')->update(['payload' => '{invalid']);
        $this->get('/admin/campaigns-inbox')->assertStatus(503)->assertDontSee('{invalid');
        Http::assertNothingSent();
    }

    private function admin(): void
    {
        $this->actingAs(new CoreUser('41', 'Synthetic administrator', 'admin', 'unused'), 'dashboard');
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(['idempotency_key' => (string) Str::uuid(), 'title' => 'Una invitación especial',
            'body' => 'Una invitación especial para tu próximo viaje.', 'image_url' => 'https://example.test/image.jpg',
            'cta_label' => 'Reservar', 'destination_screen' => 'booking', 'destination_resource_id' => null,
            'expires_at' => null, 'confirmed' => true, 'audience' => ['type' => 'all', 'language' => null]], $overrides);
    }

    private function mobileHeaders(string $key): array
    {
        $user = $this->sql->table('customers')->where('id', $this->customers[$key])->value('user_id');

        return ['Authorization' => 'Bearer '.MobileUser::findOrFail($user)->createToken('synthetic-test', ['mobile'])->plainTextToken];
    }
}
