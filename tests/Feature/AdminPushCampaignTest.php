<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Domain\Admin\Read\AvailabilityReadService;
use App\Http\Middleware\HandleAdminInertiaRequests;
use App\Mobile\MobileUser;
use Composer\InstalledVersions;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\AdminReadSqlTestCase;

final class AdminPushCampaignTest extends AdminReadSqlTestCase
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const SEND_URL = 'https://fcm.googleapis.com/v1/projects/escobarelux-test/messages:send';

    private static ?string $key = null;

    private string $credentials;

    /** @var array<string, string> */
    private array $customers = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sql->getSchemaBuilder()->table('users', fn (Blueprint $table) => $table->string('role')->nullable());
        $this->sql->table('users')->insert(['id' => 41, 'role' => 'admin']);
        foreach (['2026_10_23_000004_create_mobile_auth_tables', '2026_10_23_000002_create_mobile_engagement_tables',
            '2026_10_23_000005_enable_manual_trip_requests', '2026_11_18_000006_create_mobile_push_campaigns'] as $name) {
            (require InstalledVersions::getInstallPath('escobarelux/core').'/database/migrations/'.$name.'.php')->up();
        }
        $this->credentials = tempnam(sys_get_temp_dir(), 'escobarelux-sa-');
        file_put_contents($this->credentials, json_encode(['type' => 'service_account',
            'client_email' => 'fcm@synthetic.iam.gserviceaccount.com', 'private_key' => self::key(), 'token_uri' => self::TOKEN_URL]));
        config(['google.credentials' => null, 'google.firebase.project_id' => 'escobarelux-test',
            'google.firebase.credentials' => $this->credentials, 'mobile.push_enabled' => false]);

        $past = fn (int $days) => now('UTC')->subDays($days)->format('Y-m-d H:i:s');
        $this->customers = [
            'A' => $this->customer('Ana Upcoming', 'es'), 'B' => $this->customer('Bea Lapsed', 'en', $past(200)),
            'C' => $this->customer('Carla Never', 'es'), 'D' => $this->customer('Dan Expired', 'en'),
            'E' => $this->customer('Eva Revoked', 'es'), 'F' => $this->customer('Fred Recent', 'en', $past(10)),
        ];
        $this->trip('A', '2030-12-01 15:00:00', 'scheduled');
        $this->trip('B', $past(200), 'trip_complete');
        $this->trip('F', $past(10), 'trip_complete');
        $this->trip('F', '2030-12-02 15:00:00', 'cancelled');
        $this->device('A', 'tok-A1', 'ios', 'es');
        $this->device('A', 'tok-A2', 'android', '');
        $this->device('B', 'tok-B', 'android', 'en');
        $this->device('C', 'tok-C', 'android', 'es');
        $this->device('D', 'tok-D', 'ios', 'en', session: 'expired');
        $this->device('E', 'tok-E', 'ios', 'es', session: 'revoked');
        $this->device('F', 'tok-F', 'android', 'en');
    }

    protected function tearDown(): void
    {
        @unlink($this->credentials);
        parent::tearDown();
    }

    public function test_routes_require_an_administrator(): void
    {
        Http::fake();
        $this->post('/admin/campaigns/push', $this->payload())->assertRedirect('/admin/login');
        $this->get('/admin/campaigns/push/customers')->assertRedirect('/admin/login');
        $this->actingAs(new CoreUser('1', 'Synthetic driver', 'driver', 'unused'), 'dashboard');
        $this->post('/admin/campaigns/push', $this->payload())->assertForbidden();
        $this->postJson('/admin/campaigns/push/audience', ['audience' => ['type' => 'all']])->assertForbidden();
        $this->assertSame(0, $this->sql->table('mobile_push_campaigns')->count());
        Http::assertNothingSent();
    }

    public function test_audience_segments_and_filters_exclude_inactive_sessions(): void
    {
        Http::fake();
        $this->admin();
        $ids = fn (string ...$keys) => array_map(fn ($key) => $this->customers[$key], $keys);
        foreach ([
            [['type' => 'all'], 5, 4],
            [['type' => 'upcoming_trip'], 2, 1],
            [['type' => 'inactive', 'days' => 90], 2, 2],
            [['type' => 'inactive', 'days' => 5], 3, 3],
            [['type' => 'specific', 'customer_ids' => $ids('B', 'F', 'D', 'E')], 2, 2],
            [['type' => 'all', 'language' => 'es'], 3, 2],
            [['type' => 'all', 'platform' => 'android'], 4, 4],
            [['type' => 'all', 'language' => 'en', 'platform' => 'android'], 2, 2],
            [['type' => 'upcoming_trip', 'platform' => 'ios'], 1, 1],
        ] as [$audience, $devices, $customers]) {
            $this->postJson('/admin/campaigns/push/audience', ['audience' => $audience])->assertOk()
                ->assertExactJson(['devices' => $devices, 'customers' => $customers, 'limit' => 5000]);
        }
        $this->postJson('/admin/campaigns/push/audience', ['audience' => ['type' => 'inactive']])->assertStatus(422)
            ->assertJsonValidationErrors('audience.days');
        $this->postJson('/admin/campaigns/push/audience', ['audience' => ['type' => 'specific', 'customer_ids' => array_map('strval', range(1, 501))]])
            ->assertStatus(422)->assertJsonValidationErrors('audience.customer_ids');
        $this->postJson('/admin/campaigns/push/audience', ['audience' => ['type' => 'all', 'language' => 'fr', 'platform' => 'web']])
            ->assertStatus(422)->assertJsonValidationErrors(['audience.language', 'audience.platform']);

        $this->getJson('/admin/campaigns/push/customers?q=Bea')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertExactJson(['data' => [['id' => $this->customers['B'], 'name' => 'Bea Lapsed', 'email' => 'bea@example.test',
                'phone' => null, 'preferredLanguage' => 'en', 'devices' => 1]]]);
        $this->assertCount(6, $this->getJson('/admin/campaigns/push/customers')->json('data'));
        $this->assertSame(0, $this->getJson('/admin/campaigns/push/customers?q=Dan')->json('data.0.devices'));
        Http::assertNothingSent();
    }

    public function test_send_builds_contract_payloads_prunes_bad_tokens_and_records_counts(): void
    {
        Http::fake(function (ClientRequest $request) {
            if ($request->url() === self::TOKEN_URL) {
                return Http::response(['access_token' => 'synthetic-access-token', 'expires_in' => 3600]);
            }
            $invalid = fn (string $field) => ['error' => ['code' => 400, 'status' => 'INVALID_ARGUMENT', 'message' => 'secret provider detail',
                'details' => [['@type' => 'type.googleapis.com/google.rpc.BadRequest', 'fieldViolations' => [['field' => $field]]]]]];

            return match ($request['message']['token']) {
                'tok-C' => Http::response(['error' => ['code' => 404, 'status' => 'NOT_FOUND',
                    'details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED']]]], 404),
                'tok-F' => Http::response($invalid('message.token'), 400),
                'tok-B' => Http::response($invalid('message.android.priority'), 400),
                default => Http::response(['name' => 'projects/escobarelux-test/messages/1']),
            };
        });
        $this->admin();
        $this->post('/admin/campaigns/push', $this->payload())->assertRedirect('/admin/campaigns-push')
            ->assertSessionHas('warning', 'Notificación enviada a 2 de 5 dispositivos; 1 envíos fallaron. Se eliminaron 2 dispositivos con tokens inválidos.');

        $campaign = $this->sql->table('mobile_push_campaigns')->sole();
        $this->assertSame(['partial', 5, 2, 1, 2, 41], [$campaign->status, (int) $campaign->target_devices, (int) $campaign->sent_count,
            (int) $campaign->failed_count, (int) $campaign->pruned_count, (int) $campaign->created_by_user_id]);
        $this->assertSame(['trip_details', 'trip_42'], [$campaign->destination_screen, $campaign->destination_resource_id]);
        $this->assertSame(['type' => 'all', 'days' => null, 'customer_ids' => null, 'language' => null, 'platform' => null], json_decode($campaign->audience, true));
        $this->assertNotNull($campaign->sent_at);
        $this->assertSame(['tok-A1', 'tok-A2', 'tok-B', 'tok-D', 'tok-E'], $this->remainingTokens());
        $this->assertStringNotContainsString('tok-', json_encode($campaign));

        $sends = Http::recorded(fn (ClientRequest $request) => $request->url() === self::SEND_URL);
        $this->assertCount(5, $sends);
        $this->assertCount(1, Http::recorded(fn (ClientRequest $request) => $request->url() === self::TOKEN_URL));
        [$request] = $sends->first();
        $this->assertSame('Bearer synthetic-access-token', $request->header('Authorization')[0]);
        $message = $request['message'];
        $this->assertSame(['notification', 'data', 'token', 'android', 'apns'], array_keys($message));
        $this->assertSame(['title' => 'Tu viaje te espera', 'body' => 'Revisa los detalles de tu reserva.'], $message['notification']);
        $this->assertSame(['contract_version', 'deep_link', 'message_id'], array_keys($message['data']));
        $this->assertContainsOnly('string', $message['data']);
        $this->assertSame('1', $message['data']['contract_version']);
        $this->assertSame('push_'.$campaign->id, $message['data']['message_id']);
        $this->assertSame(['version' => 1, 'screen' => 'trip_details', 'resource_id' => 'trip_42'], json_decode($message['data']['deep_link'], true));
        $this->assertSame(['priority' => 'high'], $message['android']);
        $this->assertSame(['headers' => ['apns-priority' => '10'], 'payload' => ['aps' => ['sound' => 'default']]], $message['apns']);

        $this->inertia();
        $this->get('/admin/campaigns-push')->assertOk()->assertJsonPath('props.data.kind', 'push_campaigns')
            ->assertJsonPath('props.data.configured', true)->assertJsonPath('props.data.pushEnabledForApp', false)
            ->assertJsonPath('props.data.campaigns.0.status', 'partial')->assertJsonPath('props.data.campaigns.0.prunedCount', 2)
            ->assertJsonPath('props.data.campaigns.0.destination', ['screen' => 'trip_details', 'resourceId' => 'trip_42'])
            ->assertDontSee('synthetic-access-token')->assertDontSee('tok-A1');
    }

    public function test_simple_destinations_send_null_resource_and_successful_campaigns_are_sent(): void
    {
        Http::fake([self::TOKEN_URL => Http::response(['access_token' => 'synthetic-access-token', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/escobarelux-test/messages/1'])]);
        $this->admin();
        $this->post('/admin/campaigns/push', $this->payload(['destination_screen' => 'promotions', 'destination_resource_id' => 'ignored',
            'audience' => ['type' => 'upcoming_trip']]))->assertSessionHas('success', 'Notificación enviada a 2 dispositivos.');
        $campaign = $this->sql->table('mobile_push_campaigns')->sole();
        $this->assertSame(['sent', null], [$campaign->status, $campaign->destination_resource_id]);
        $sends = Http::recorded(fn (ClientRequest $request) => $request->url() === self::SEND_URL);
        $this->assertCount(2, $sends);
        foreach ($sends as [$request]) {
            $this->assertSame('{"version":1,"screen":"promotions","resource_id":null}', $request['message']['data']['deep_link']);
        }
    }

    public function test_invalid_input_unconfigured_fcm_and_oversized_audiences_are_rejected_without_http(): void
    {
        Http::fake();
        $this->admin();
        $this->post('/admin/campaigns/push', $this->payload(['title' => str_repeat('a', 66), 'destination_resource_id' => null, 'confirmed' => false]))
            ->assertSessionHasErrors(['title', 'destination_resource_id', 'confirmed']);
        $this->post('/admin/campaigns/push', $this->payload(['destination_screen' => 'settings']))->assertSessionHasErrors('destination_screen');
        $this->post('/admin/campaigns/push', $this->payload(['audience' => ['type' => 'specific', 'customer_ids' => [$this->customers['D']]]]))
            ->assertSessionHasErrors(['audience' => 'La audiencia seleccionada no tiene dispositivos con sesión activa.']);

        config(['google.firebase.project_id' => null]);
        $this->post('/admin/campaigns/push', $this->payload())
            ->assertSessionHasErrors(['push' => 'Firebase Cloud Messaging no está configurado; no se envió ninguna notificación.']);
        $this->inertia();
        $this->get('/admin/campaigns-push')->assertOk()->assertJsonPath('props.data.configured', false)
            ->assertJsonPath('props.data.ready', true)->assertJsonPath('props.data.campaigns', []);
        $this->assertSame('not_configured', $this->app->make(AvailabilityReadService::class)->integrations()['items'][2]['status']);

        config(['google.firebase.project_id' => 'escobarelux-test']);
        $user = $this->sql->table('users')->insertGetId(['role' => 'customer']);
        $customer = $this->sql->table('customers')->insertGetId(['name' => 'Bulk', 'user_id' => $user]);
        $session = $this->mobileSession($user);
        foreach (array_chunk(range(1, 5000), 500) as $chunk) {
            $this->sql->table('mobile_devices')->insert(array_map(fn ($i) => ['id' => (string) Str::uuid(), 'customer_id' => $customer,
                'user_id' => $user, 'session_id' => $session, 'installation_id' => 'bulk-'.$i, 'token_hash' => hash('sha256', 'bulk-'.$i),
                'encrypted_token' => 'unused', 'platform' => 'ios', 'app_version' => '1', 'preferred_language' => 'en'], $chunk));
        }
        $this->post('/admin/campaigns/push', $this->payload())->assertSessionHasErrors('audience');
        $this->assertSame(0, $this->sql->table('mobile_push_campaigns')->count());
        Http::assertNothingSent();
    }

    public function test_push_capability_requires_fcm_configuration_and_the_explicit_switch(): void
    {
        Http::fake();
        $flag = fn () => $this->getJson('/api/v1/configuration')->assertOk()->json('data.capabilities.push_notifications');
        $this->assertFalse($flag());
        config(['mobile.push_enabled' => true]);
        $this->assertTrue($flag());
        $item = $this->app->make(AvailabilityReadService::class)->integrations()['items'][2];
        $this->assertSame(['firebase', 'configured'], [$item['id'], $item['status']]);
        $this->assertStringNotContainsString('escobarelux-test', json_encode($item));
        config(['google.firebase.credentials' => $this->credentials.'.missing']);
        $this->assertFalse($flag());
        config(['google.firebase.credentials' => $this->credentials, 'google.firebase.project_id' => null]);
        $this->assertFalse($flag());
        Http::assertNothingSent();
    }

    private function payload(array $overrides = []): array
    {
        return array_replace(['title' => 'Tu viaje te espera', 'body' => 'Revisa los detalles de tu reserva.',
            'destination_screen' => 'trip_details', 'destination_resource_id' => 'trip_42',
            'audience' => ['type' => 'all', 'language' => null, 'platform' => null], 'confirmed' => true], $overrides);
    }

    private function customer(string $name, string $language, ?string $lastTrip = null): string
    {
        $user = $this->sql->table('users')->insertGetId(['role' => 'customer']);

        return (string) $this->sql->table('customers')->insertGetId(['name' => $name, 'user_id' => $user,
            'email' => strtolower(strtok($name, ' ')).'@example.test', 'preferred_language' => $language, 'last_trip_at' => $lastTrip]);
    }

    private function trip(string $customer, string $scheduledAt, string $status): void
    {
        $this->insertTrip(['customer_id' => $this->customers[$customer], 'scheduled_at' => $scheduledAt,
            'date' => substr($scheduledAt, 0, 10), 'current_status' => $status]);
    }

    private function mobileSession(int $user, ?string $expiresAt = null): int
    {
        return $this->sql->table('mobile_access_tokens')->insertGetId(['tokenable_type' => (new MobileUser)->getMorphClass(),
            'tokenable_id' => $user, 'name' => 'mobile', 'token' => hash('sha256', Str::random(40)), 'abilities' => '["mobile"]',
            'expires_at' => $expiresAt, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function device(string $customer, string $token, string $platform, string $language, string $session = 'active'): void
    {
        $user = (int) $this->sql->table('customers')->where('id', $this->customers[$customer])->value('user_id');
        $sessionId = match ($session) {
            'expired' => $this->mobileSession($user, now('UTC')->subMinute()->format('Y-m-d H:i:s')),
            'revoked' => 999999,
            default => $this->mobileSession($user),
        };
        $this->sql->table('mobile_devices')->insert(['id' => (string) Str::uuid(), 'customer_id' => $this->customers[$customer],
            'user_id' => $user, 'session_id' => $sessionId, 'installation_id' => 'install-'.$token, 'token_hash' => hash('sha256', $token),
            'encrypted_token' => Crypt::encryptString($token), 'platform' => $platform, 'app_version' => '1.0.0',
            'preferred_language' => $language, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function remainingTokens(): array
    {
        $tokens = $this->sql->table('mobile_devices')->pluck('encrypted_token')->map(fn ($value) => Crypt::decryptString($value))->all();
        sort($tokens);

        return $tokens;
    }

    private static function key(): string
    {
        if (self::$key === null) {
            // A throwaway key; the minimal config lets Windows OpenSSL builds generate it.
            $config = tempnam(sys_get_temp_dir(), 'escobarelux-ssl-');
            file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
            $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
            openssl_pkey_export(openssl_pkey_new($options), $private, null, $options);
            @unlink($config);
            self::$key = $private;
        }

        return self::$key;
    }

    private function inertia(): void
    {
        $version = app(HandleAdminInertiaRequests::class)->version(Request::create('/admin'));
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version ?? '']);
    }

    private function admin(): void
    {
        $this->actingAs(new CoreUser('41', 'Synthetic admin', 'admin', 'unused'), 'dashboard');
    }
}
