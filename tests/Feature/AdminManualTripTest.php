<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Domain\Admin\Read\CustomerReadService;
use App\Domain\Admin\Read\OverviewReadService;
use App\Domain\Admin\Read\ReadFilters;
use App\Domain\Admin\Read\ReportsReadService;
use App\Domain\Admin\Read\TripReadService;
use Composer\InstalledVersions;
use EscobareLux\Core\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdminReadSqlTestCase;

final class AdminManualTripTest extends AdminReadSqlTestCase
{
    private int $requestId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sql->getSchemaBuilder()->table('users', fn (Blueprint $table) => $table->string('role')->nullable());
        $this->sql->table('users')->insert(['id' => 41, 'role' => 'admin']);
        (require InstalledVersions::getInstallPath('escobarelux/core').'/database/migrations/2026_10_23_000005_enable_manual_trip_requests.php')->up();
        $this->requestId = $this->insertTrip([
            'trip_number' => 'MOB-0001', 'created_via' => 'mobile_app', 'user_id' => null,
            'reservation_state' => 'pending_quote', 'requested_vehicle_option_id' => 'suv_1',
            'base_fare' => null, 'total_amount' => null, 'tip_amount' => '0.00',
            'payment_status' => 'Unpaid', 'current_status' => 'scheduled', 'assignment_status' => 'unassigned',
            'scheduled_at' => '2030-11-01 12:00:00', 'date' => '2026-11-01',
            'metadata' => '{"manual_reservation":{"method":"manual_request"}}',
        ]);
    }

    public function test_admin_quotes_then_confirms_same_trip_without_charging_or_assigning_driver(): void
    {
        $this->admin();
        $legacy = (array) $this->sql->table('trips')->find(1);
        $this->post($this->url('confirm'))->assertSessionHasErrors('reservation_state');
        $this->post($this->url('quote'), ['amount_minor' => 16525, 'currency' => 'USD'])->assertRedirect('/admin/trips');
        $trip = $this->sql->table('trips')->find($this->requestId);
        $this->assertSame('pending_confirmation', $trip->reservation_state);
        $this->assertEquals(165.25, $trip->total_amount);
        $audit = json_decode($trip->metadata, true)['manual_reservation'];
        $this->assertSame(41, $audit['quoted_by']);
        $this->assertSame('USD', $audit['quote_currency']);
        $this->post($this->url('confirm'))->assertRedirect('/admin/trips');
        $trip = $this->sql->table('trips')->find($this->requestId);
        $this->assertSame('confirmed', $trip->reservation_state);
        $this->assertSame('Unpaid', $trip->payment_status);
        $this->assertSame('unassigned', $trip->assignment_status);
        $this->assertNull($trip->user_id);
        $this->assertSame('Confirmada', (new TripReadService)->find((string) $this->requestId)['statusLabel']);
        $this->sql->table('trips')->where('id', $this->requestId)->update(['current_status' => 'on_my_way']);
        $this->assertSame('En camino', (new TripReadService)->find((string) $this->requestId)['statusLabel']);
        $this->assertSame(41, json_decode($trip->metadata, true)['manual_reservation']['confirmed_by']);
        $this->post($this->url('quote'), ['amount_minor' => 17000, 'currency' => 'USD'])->assertSessionHasErrors('reservation_state');
        $this->assertSame($legacy, (array) $this->sql->table('trips')->find(1));
        Http::assertNothingSent();
    }

    public function test_accepted_quote_review_exposes_fixed_price_and_return_leg_without_internal_rules(): void
    {
        $quoteId = '12345678-1234-4123-8123-123456789abc';
        $metadata = ['manual_reservation' => ['method' => 'manual_request'], 'pricing_quote' => [
            'id' => $quoteId, 'accepted_by' => 999, 'snapshot' => ['secret' => 'internal-pricing-secret'],
            'pricing' => ['total' => 25000, 'currency' => 'USD', 'internal' => 'never-expose'],
            'return_leg' => ['pickup' => ['address' => 'Synthetic return pickup', 'place_id' => 'private-place-a'],
                'dropoff' => ['address' => 'Synthetic return destination', 'place_id' => 'private-place-b'],
                'scheduled_at' => '2030-11-02T02:00:00Z'],
        ]];
        $this->sql->table('trips')->where('id', $this->requestId)->update([
            'trip_type' => 'Round Trip', 'reservation_state' => 'pending_confirmation',
            'base_fare' => '250.00', 'total_amount' => '250.00', 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR),
        ]);
        $before = (array) $this->sql->table('trips')->find($this->requestId);
        $this->sql->enableQueryLog();
        $trip = (new TripReadService)->find((string) $this->requestId);

        $this->assertSame(['id' => $quoteId, 'totalMinor' => 25000, 'currency' => 'USD',
            'returnLeg' => ['pickupAddress' => 'Synthetic return pickup', 'dropoffAddress' => 'Synthetic return destination',
                'scheduledAt' => '2030-11-02T02:00:00Z']], $trip['acceptedQuote']);
        $this->assertNull((new TripReadService)->find('1')['acceptedQuote']);
        $serialized = json_encode($trip, JSON_THROW_ON_ERROR);
        foreach (['internal-pricing-secret', 'never-expose', 'private-place-a', 'private-place-b', 'accepted_by'] as $secret) {
            $this->assertStringNotContainsString($secret, $serialized);
        }
        $this->assertSame('Pendiente de confirmación', $trip['statusLabel']);
        $this->assertOnlySelects();
        $this->assertSame($before, (array) $this->sql->table('trips')->find($this->requestId));
        Http::assertNothingSent();

        $metadata['pricing_quote']['return_leg']['scheduled_at'] = '2030-99-99T02:00:00Z';
        $this->sql->table('trips')->where('id', $this->requestId)->update(['metadata' => json_encode($metadata, JSON_THROW_ON_ERROR)]);
        $this->assertNull((new TripReadService)->find((string) $this->requestId)['acceptedQuote']['returnLeg']);
        $metadata['pricing_quote']['pricing']['total'] = 250.00;
        $this->sql->table('trips')->where('id', $this->requestId)->update(['metadata' => json_encode($metadata, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)]);
        $this->assertNull((new TripReadService)->find((string) $this->requestId)['acceptedQuote']);
    }

    public function test_quote_validation_and_role_authorization_prevent_forged_mutations(): void
    {
        $before = (array) $this->sql->table('trips')->find($this->requestId);
        $this->post($this->url('quote'), ['amount_minor' => 100, 'currency' => 'USD'])->assertRedirect('/admin/login');
        foreach (['driver', 'customer'] as $role) {
            $this->actingAs(new CoreUser('1', 'Synthetic identity', $role, 'unused'), 'dashboard');
            $this->post($this->url('quote'), ['amount_minor' => 100, 'currency' => 'USD'])->assertForbidden();
            $this->post($this->url('confirm'))->assertForbidden();
        }
        $this->admin();
        foreach ([[0, 'USD'], [-1, 'USD'], [1.5, 'USD'], [10000000000, 'USD'], [100, 'EUR']] as [$amount, $currency]) {
            $this->post($this->url('quote'), ['amount_minor' => $amount, 'currency' => $currency])->assertSessionHasErrors();
        }
        $this->post('/admin/trips/999/quote', ['amount_minor' => 100, 'currency' => 'USD'])->assertNotFound();
        $this->post('/admin/trips/1/confirm')->assertSessionHasErrors('reservation_state');
        $this->assertSame($before, (array) $this->sql->table('trips')->find($this->requestId));
    }

    public function test_admin_posts_require_real_dashboard_csrf_handshake(): void
    {
        $this->app->instance('env', 'local');
        $this->admin();
        $this->post($this->url('quote'), ['amount_minor' => 100, 'currency' => 'USD'])->assertStatus(419);
        $this->post($this->url('confirm'))->assertStatus(419);
        $this->withSession(['_token' => 'synthetic-csrf-token']);
        $this->post($this->url('quote'), ['_token' => 'synthetic-csrf-token', 'amount_minor' => 100, 'currency' => 'USD'])->assertRedirect('/admin/trips');
        $this->post($this->url('confirm'), ['_token' => 'synthetic-csrf-token'])->assertRedirect('/admin/trips');
    }

    public function test_pending_requests_remain_visible_with_null_fare_but_are_excluded_from_financial_totals(): void
    {
        $reader = new TripReadService;
        $pending = $reader->find((string) $this->requestId);
        $this->assertNull($pending['totalMinor']);
        $this->assertNull($pending['baseFareMinor']);
        $this->assertSame('Pendiente de cotización', $pending['statusLabel']);
        $this->assertSame('suv_1', $pending['requestedVehicleOptionId']);
        $this->assertSame(2, $reader->page(ReadFilters::trips([]))['pagination']['total']);
        $this->admin();
        $customer = Customer::create(['name' => 'Synthetic request customer']);
        $this->sql->table('trips')->whereIn('id', [1, $this->requestId])->update(['customer_id' => $customer->id]);
        $this->post($this->url('quote'), ['amount_minor' => 16525, 'currency' => 'USD'])->assertRedirect();
        $filters = ReadFilters::trips(['from' => '2026-11-01', 'to' => '2026-11-01']);
        $this->assertSame(22025, app(OverviewReadService::class)->read($filters)['summary']['recordedTotalMinor']);
        $this->assertSame(22025, app(CustomerReadService::class)->find((string) $customer->id)['recordedTotalMinor']);
        $this->assertSame([['paymentStatus' => 'Paid', 'tripCount' => 1, 'recordedTotalMinor' => 22025]],
            app(ReportsReadService::class)->read('amounts', $filters)['result']['items']);
        $this->post($this->url('confirm'))->assertRedirect();
        $this->assertSame(38550, app(OverviewReadService::class)->read($filters)['summary']['recordedTotalMinor']);
        $this->assertSame(38550, app(CustomerReadService::class)->find((string) $customer->id)['recordedTotalMinor']);
        $this->assertSame(22025, $reader->find('1')['totalMinor']);
        Http::assertNothingSent();
    }

    private function admin(): void
    {
        $this->actingAs(new CoreUser('41', 'Synthetic admin', 'admin', 'unused'), 'dashboard');
    }

    private function url(string $action): string
    {
        return '/admin/trips/'.$this->requestId.'/'.$action;
    }
}
