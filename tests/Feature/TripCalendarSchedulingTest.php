<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Domain\Admin\Read\AvailabilityReadService;
use App\Http\Middleware\HandleAdminInertiaRequests;
use App\Services\Google\GoogleAuthException;
use App\Services\Google\GoogleServiceAccountTokens;
use Composer\InstalledVersions;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminReadSqlTestCase;

final class TripCalendarSchedulingTest extends AdminReadSqlTestCase
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const EVENTS_URL = 'https://www.googleapis.com/calendar/v3/calendars/business%40group.calendar.google.com/events';

    private static ?array $key = null;

    private int $tripId;

    private string $credentials;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $schema = $this->sql->getSchemaBuilder();
        $schema->table('users', fn (Blueprint $table) => $table->string('role')->nullable());
        $schema->table('trips', function (Blueprint $table) {
            $table->unsignedInteger('passenger_count')->nullable();
            $table->unsignedInteger('carry_on_luggage')->nullable();
            $table->unsignedInteger('checked_luggage')->nullable();
            $table->string('flight_number')->nullable();
        });
        $this->sql->table('users')->insert(['id' => 41, 'role' => 'admin']);
        (require InstalledVersions::getInstallPath('escobarelux/core').'/database/migrations/2026_10_23_000005_enable_manual_trip_requests.php')->up();
        $this->tripId = $this->insertTrip([
            'trip_number' => 'MOB-0001', 'created_via' => 'mobile_app', 'user_id' => null,
            'reservation_state' => 'pending_confirmation', 'requested_vehicle_option_id' => 'suv_1',
            'client_name' => 'Synthetic client', 'client_phone' => '+12135550199', 'client_email' => 'client@example.test',
            'base_fare' => '165.25', 'total_amount' => '165.25', 'tip_amount' => '0.00',
            'payment_status' => 'Unpaid', 'current_status' => 'scheduled', 'assignment_status' => 'unassigned',
            'scheduled_at' => '2030-11-01 12:00:00', 'date' => '2030-11-01', 'pickup_time' => '05:00:00',
            'pickup_address' => 'LAX Terminal 4', 'dropoff_address' => 'Beverly Hills Hotel',
            'stops' => '[{"address":"Synthetic stop"}]', 'notes' => 'Synthetic note', 'flight_number' => 'AA100',
            'passenger_count' => 3, 'carry_on_luggage' => 2, 'checked_luggage' => 1,
            'metadata' => json_encode(['manual_reservation' => [
                'method' => 'manual_request', 'service_type' => 'hourly', 'service_hours' => 3,
                'requested_vehicle' => ['id' => 'suv_1', 'name' => 'Escalade ESV'],
                'quoted_at' => '2030-10-01T00:00:00+00:00', 'quoted_by' => 41, 'quote_currency' => 'USD',
            ]]),
        ]);
        $this->credentials = tempnam(sys_get_temp_dir(), 'escobarelux-sa-');
        file_put_contents($this->credentials, json_encode(['type' => 'service_account',
            'client_email' => 'calendar@synthetic.iam.gserviceaccount.com', 'private_key' => self::key()['private'],
            'token_uri' => self::TOKEN_URL]));
        config(['app.url' => 'https://admin.example.test', 'google.credentials' => null, 'google.calendar.id' => null]);
    }

    protected function tearDown(): void
    {
        @unlink($this->credentials);
        parent::tearDown();
    }

    public function test_confirmation_schedules_one_event_with_expected_payload_and_safe_metadata(): void
    {
        $this->configure();
        Http::fake([self::TOKEN_URL => Http::response(['access_token' => 'synthetic-access-token', 'expires_in' => 3600]),
            'www.googleapis.com/*' => Http::response(['id' => 'trip00000002', 'htmlLink' => 'https://www.google.com/calendar/event?eid=synthetic'])]);
        $this->admin();
        $this->post($this->url('confirm'))->assertRedirect('/admin/trips')
            ->assertSessionHas('success', 'Reserva confirmada y agendada en Google Calendar.');

        $trip = $this->sql->table('trips')->find($this->tripId);
        $this->assertSame('confirmed', $trip->reservation_state);
        $meta = json_decode($trip->metadata, true);
        $this->assertSame(41, $meta['manual_reservation']['confirmed_by']);
        $this->assertSame('Escalade ESV', $meta['manual_reservation']['requested_vehicle']['name']);
        $this->assertSame(['status', 'event_id', 'html_link', 'synced_at', 'error_code'], array_keys($meta['calendar']));
        $this->assertSame('scheduled', $meta['calendar']['status']);
        $this->assertSame($this->eventId(), $meta['calendar']['event_id']);
        $this->assertSame('https://www.google.com/calendar/event?eid=synthetic', $meta['calendar']['html_link']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/', $meta['calendar']['synced_at']);
        $this->assertNull($meta['calendar']['error_code']);
        $this->assertStringNotContainsString('synthetic-access-token', $trip->metadata);
        $this->assertStringNotContainsString('PRIVATE KEY', $trip->metadata);

        Http::assertSentCount(2);
        Http::assertSent(function (ClientRequest $request) {
            if ($request->url() !== self::TOKEN_URL) {
                return false;
            }
            [$header, $claims, $signature] = explode('.', $request['assertion']);
            $decode = fn (string $value) => base64_decode(strtr($value, '-_', '+/'));
            $claims = json_decode($decode($claims), true);

            return $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
                && json_decode($decode($header), true) === ['alg' => 'RS256', 'typ' => 'JWT']
                && $claims['iss'] === 'calendar@synthetic.iam.gserviceaccount.com' && $claims['aud'] === self::TOKEN_URL
                && $claims['scope'] === 'https://www.googleapis.com/auth/calendar.events' && $claims['exp'] - $claims['iat'] === 3600
                && openssl_verify($header.'.'.explode('.', $request['assertion'])[1], $decode($signature),
                    self::key()['public'], OPENSSL_ALGO_SHA256) === 1;
        });
        Http::assertSent(function (ClientRequest $request) {
            $event = $request->data();
            $description = $event['description'] ?? '';
            foreach (['Servicio: Por horas (3 h)', 'Paradas: Synthetic stop', 'Destino: Beverly Hills Hotel', 'Pasajeros: 3',
                'Equipaje: 2 de mano · 1 documentado', 'Vehículo solicitado: Escalade ESV', 'Vuelo: AA100',
                'Teléfono: +12135550199', 'Email: client@example.test', 'Notas: Synthetic note',
                'Total confirmado: $165.25 USD', 'https://admin.example.test/admin/trips?q=MOB-0001'] as $line) {
                if (! str_contains($description, $line)) {
                    return false;
                }
            }

            return $request->method() === 'POST' && $request->url() === self::EVENTS_URL.'?sendUpdates=none'
                && $request->hasHeader('Authorization', 'Bearer synthetic-access-token')
                && $event['id'] === $this->eventId() && $event['status'] === 'confirmed'
                && $event['summary'] === 'ESCOBARE LUX · MOB-0001 · Synthetic client'
                && $event['location'] === 'LAX Terminal 4'
                && $event['start'] === ['dateTime' => '2030-11-01T05:00:00-07:00', 'timeZone' => 'America/Los_Angeles']
                && $event['end'] === ['dateTime' => '2030-11-01T08:00:00-07:00', 'timeZone' => 'America/Los_Angeles']
                && $event['extendedProperties'] === ['private' => ['trip_id' => (string) $this->tripId]]
                && ! array_key_exists('attendees', $event);
        });

        $this->inertia();
        $this->get('/admin/trips')->assertOk()
            ->assertJsonPath('props.flash.success', 'Reserva confirmada y agendada en Google Calendar.')
            ->assertJsonPath('props.data.items.0.calendar', ['status' => 'scheduled', 'errorCode' => null,
                'syncedAt' => $meta['calendar']['synced_at'], 'htmlLink' => 'https://www.google.com/calendar/event?eid=synthetic'])
            ->assertDontSee('synthetic-access-token');
    }

    public function test_existing_event_conflict_updates_with_put_and_reuses_cached_token(): void
    {
        $this->configure();
        Http::fake(fn (ClientRequest $request) => match (true) {
            $request->url() === self::TOKEN_URL => Http::response(['access_token' => 'synthetic-access-token', 'expires_in' => 3600]),
            $request->method() === 'POST' => Http::response(['error' => ['code' => 409]], 409),
            default => Http::response(['htmlLink' => 'https://www.google.com/calendar/event?eid=updated']),
        });
        $this->admin();
        $this->post($this->url('confirm'))->assertRedirect('/admin/trips');
        $this->post($this->url('calendar-sync'))->assertRedirect('/admin/trips')
            ->assertSessionHas('success', 'Agenda actualizada y agendada en Google Calendar.');

        $calendar = json_decode($this->sql->table('trips')->find($this->tripId)->metadata, true)['calendar'];
        $this->assertSame(['scheduled', $this->eventId()], [$calendar['status'], $calendar['event_id']]);
        $this->assertSame('https://www.google.com/calendar/event?eid=updated', $calendar['html_link']);
        Http::assertSentCount(5);
        $this->assertCount(1, Http::recorded(fn (ClientRequest $request) => $request->url() === self::TOKEN_URL));
        $this->assertCount(2, Http::recorded(fn (ClientRequest $request) => $request->method() === 'PUT'
            && $request->url() === self::EVENTS_URL.'/'.$this->eventId().'?sendUpdates=none' && $request['status'] === 'confirmed'));
    }

    public function test_provider_failures_keep_trip_confirmed_and_record_short_error_codes(): void
    {
        $this->configure();
        $token = 400;
        $event = 200;
        Http::fake(function (ClientRequest $request) use (&$token, &$event) {
            return $request->url() === self::TOKEN_URL
                ? Http::response($token === 200 ? ['access_token' => 'synthetic-access-token', 'expires_in' => 3600]
                    : ['error' => 'invalid_grant', 'detail' => 'secret provider details'], $token)
                : Http::response(['error' => 'secret provider details'], $event);
        });
        $this->admin();
        $this->post($this->url('confirm'))->assertRedirect('/admin/trips')
            ->assertSessionHas('warning', 'Reserva confirmada, pero no se pudo agendar en Google Calendar. Usa «Reintentar agenda».');
        $this->assertSame('confirmed', $this->sql->table('trips')->find($this->tripId)->reservation_state);
        $this->assertSame(['failed', 'calendar_auth_failed'], $this->calendarState());

        $token = 200;
        foreach ([[500, 'calendar_request_failed'], [403, 'calendar_auth_failed'], [404, 'calendar_not_found'],
            [401, 'calendar_auth_failed'], [401, 'calendar_auth_failed']] as [$event, $code]) {
            $this->post($this->url('calendar-sync'))->assertRedirect('/admin/trips')->assertSessionHas('warning');
            $this->assertSame(['failed', $code], $this->calendarState());
        }
        // Rejected grant, one cached token, then a fresh token only after the first 401 discards it.
        $this->assertCount(3, Http::recorded(fn (ClientRequest $request) => $request->url() === self::TOKEN_URL));
        $trip = $this->sql->table('trips')->find($this->tripId);
        $this->assertSame('confirmed', $trip->reservation_state);
        $this->assertStringNotContainsString('secret provider details', $trip->metadata);
        $this->assertStringNotContainsString('synthetic-access-token', $trip->metadata);
    }

    public function test_unconfigured_calendar_records_not_configured_without_http(): void
    {
        Http::fake();
        $availability = $this->app->make(AvailabilityReadService::class);
        $this->assertSame('not_configured', $availability->integrations()['items'][4]['status']);
        $this->admin();
        $this->post($this->url('confirm'))->assertRedirect('/admin/trips')
            ->assertSessionHas('warning', 'Reserva confirmada. Google Calendar no está configurado; no se creó el evento.');
        $this->assertSame('confirmed', $this->sql->table('trips')->find($this->tripId)->reservation_state);
        $this->assertSame(['not_configured', 'calendar_not_configured'], $this->calendarState());
        config(['google.calendar.id' => 'business@group.calendar.google.com', 'google.credentials' => $this->credentials.'.missing']);
        $this->post($this->url('calendar-sync'))->assertSessionHas('warning');
        $this->assertSame(['not_configured', 'calendar_not_configured'], $this->calendarState());
        Http::assertNothingSent();

        $this->configure();
        $item = $availability->integrations()['items'][4];
        $this->assertSame(['google_calendar', 'configured'], [$item['id'], $item['status']]);
        $this->assertStringNotContainsString('business@group', json_encode($item));
        $this->assertStringNotContainsString('escobarelux-sa-', json_encode($item));
    }

    public function test_retry_route_requires_admin_and_a_confirmed_trip(): void
    {
        Http::fake();
        $this->configure();
        $this->post($this->url('calendar-sync'))->assertRedirect('/admin/login');
        $this->actingAs(new CoreUser('1', 'Synthetic driver', 'driver', 'unused'), 'dashboard');
        $this->post($this->url('calendar-sync'))->assertForbidden();
        $this->admin();
        $this->post($this->url('calendar-sync'))->assertSessionHasErrors('calendar');
        $this->post('/admin/trips/999/calendar-sync')->assertNotFound();
        $this->post('/admin/trips/1/calendar-sync')->assertSessionHasErrors('calendar');
        $this->assertArrayNotHasKey('calendar', json_decode($this->sql->table('trips')->find($this->tripId)->metadata, true));
        Http::assertNothingSent();
    }

    public function test_token_provider_caches_per_scope_and_rejects_invalid_credentials(): void
    {
        Http::fake([self::TOKEN_URL => Http::sequence()
            ->push(['access_token' => 'first-token', 'expires_in' => 3600])
            ->push(['access_token' => 'second-token', 'expires_in' => 3600])]);
        $tokens = (new GoogleServiceAccountTokens)->withCredentials($this->credentials);
        $this->assertSame('first-token', $tokens->token('https://www.googleapis.com/auth/calendar.events'));
        $this->assertSame('first-token', $tokens->token(['https://www.googleapis.com/auth/calendar.events']));
        $this->assertSame('second-token', (new GoogleServiceAccountTokens)
            ->token('https://www.googleapis.com/auth/firebase.messaging', $this->credentials));
        Http::assertSentCount(2);

        $invalid = $this->credentials.'.invalid';
        foreach (['', '{"client_email":"x@example.test"}', '{"client_email":"x@example.test","private_key":"not a key"}',
            json_encode(['client_email' => 'x@example.test', 'private_key' => self::key()['private'], 'token_uri' => 'http://insecure.test'])] as $content) {
            file_put_contents($invalid, $content);
            try {
                $tokens->token('scope', $invalid);
                $this->fail('Invalid credentials were accepted.');
            } catch (GoogleAuthException $exception) {
                $this->assertStringNotContainsString('PRIVATE KEY', $exception->getMessage());
            }
        }
        @unlink($invalid);
        Http::assertSentCount(2);
        $this->expectException(GoogleAuthException::class);
        $tokens->token('scope', $invalid);
    }

    private static function key(): array
    {
        if (self::$key === null) {
            // A throwaway key; the minimal config lets Windows OpenSSL builds generate it.
            $config = tempnam(sys_get_temp_dir(), 'escobarelux-ssl-');
            file_put_contents($config, "[req]\ndistinguished_name=dn\n[dn]\n");
            $options = ['config' => $config, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
            $key = openssl_pkey_new($options);
            openssl_pkey_export($key, $private, null, $options);
            @unlink($config);
            self::$key = ['private' => $private, 'public' => openssl_pkey_get_details($key)['key']];
        }

        return self::$key;
    }

    private function configure(): void
    {
        config(['google.credentials' => $this->credentials, 'google.calendar.id' => 'business@group.calendar.google.com']);
    }

    private function eventId(): string
    {
        return 'trip'.str_pad((string) $this->tripId, 8, '0', STR_PAD_LEFT);
    }

    private function calendarState(): array
    {
        $calendar = json_decode($this->sql->table('trips')->find($this->tripId)->metadata, true)['calendar'];

        return [$calendar['status'], $calendar['error_code']];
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

    private function url(string $action): string
    {
        return '/admin/trips/'.$this->tripId.'/'.$action;
    }
}
