<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Http\Middleware\HandleAdminInertiaRequests;
use EscobareLux\Core\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AdminReadSqlTestCase;

final class AdminDashboardHttpTest extends AdminReadSqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sql->getSchemaBuilder()->table('users', function (Blueprint $table): void {
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->nullable();
            $table->string('remember_token')->nullable();
            $table->timestamps();
        });
        $this->sql->table('users')->insert([
            'id' => 41, 'name' => 'Synthetic administrator', 'email' => 'admin@example.test',
            'password' => password_hash('synthetic-password', PASSWORD_BCRYPT, ['cost' => 4]),
            'role' => 'admin', 'remember_token' => 'dispatch-token-must-survive',
        ]);
        $this->sql->getSchemaBuilder()->create('settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });
    }

    public function test_current_trip_http_props_are_explicit_and_exclude_private_operational_payloads(): void
    {
        $before = $this->snapshot();
        $this->signIn();
        $this->sql->enableQueryLog();
        $response = $this->get('/admin/trips')->assertOk()->assertHeader('X-Inertia', 'true');
        $response->assertJsonPath('component', 'Admin/LiveDashboard')
            ->assertJsonPath('props.mode', 'live')->assertJsonPath('props.section', 'trips')
            ->assertJsonPath('props.auth.user', ['id' => '41', 'name' => 'Synthetic administrator', 'role' => 'admin'])
            ->assertJsonPath('props.data.kind', 'trips')->assertJsonPath('props.data.pagination.total', 1)
            ->assertJsonPath('props.data.items.0.tripNumber', 'DSP-1500')
            ->assertJsonPath('props.data.items.0.totalMinor', 22025)
            ->assertJsonPath('props.data.items.0.customerId', null)
            ->assertJsonPath('props.data.items.0.source', 'dispatch')
            ->assertJsonPath('props.data.items.0.scheduledAt', null);
        $body = $response->getContent();
        foreach (['Historical reservation note', 'Historical driver note', 'synthetic-payment', 'synthetic-session',
            'dispatch-token-must-survive', 'admin@example.test', 'password', 'metadata', 'created_by_user_id'] as $private) {
            $this->assertStringNotContainsString($private, $body);
        }
        $this->assertArrayNotHasKey('preview', $response->json('props'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertOnlySelects();
        $this->assertSame($before, $this->snapshot());
        Http::assertNothingSent();
    }

    public function test_customers_do_not_infer_an_identity_from_historical_trip_snapshots(): void
    {
        $this->signIn();
        $this->get('/admin/customers')->assertOk()->assertJsonPath('props.data.items', [])
            ->assertJsonPath('props.data.pagination.total', 0);
        $customer = Customer::create(['name' => 'Current profile', 'email' => 'profile@example.test',
            'moovs_customer_id' => 'private-provider-id', 'stripe_customer_id' => 'private-stripe-id']);
        $this->sql->table('trips')->where('id', 1)->update(['customer_id' => $customer->id]);
        $response = $this->get('/admin/customers')->assertOk()
            ->assertJsonPath('props.data.items.0.name', 'Current profile')
            ->assertJsonPath('props.data.items.0.tripCount', 1)
            ->assertJsonPath('props.data.items.0.recordedTotalMinor', 22025);
        $response->assertDontSee('private-provider-id')->assertDontSee('private-stripe-id');
    }

    public function test_bounded_filter_and_pagination_links_query_the_same_canonical_trips_and_reports(): void
    {
        foreach (range(1, 31) as $index) {
            $this->insertTrip(['client_name' => 'Selected contact', 'current_status' => 'scheduled',
                'date' => '2026-10-20', 'created_via' => 'admin', 'total_amount' => '0.10']);
        }
        $this->signIn();
        $query = http_build_query(['q' => 'Selected', 'source' => 'admin', 'status' => 'scheduled', 'page' => 2, 'per_page' => 25]);
        $this->get('/admin/trips?'.$query)->assertOk()->assertJsonCount(6, 'props.data.items')
            ->assertJsonPath('props.data.pagination', ['page' => 2, 'perPage' => 25, 'total' => 31, 'lastPage' => 2])
            ->assertJsonPath('props.data.items.0.statusLabel', 'Programado');
        $this->get('/admin/reports?report=trips&'.$query)->assertOk()
            ->assertJsonPath('props.data.report', 'trips')->assertJsonCount(6, 'props.data.result.items')
            ->assertJsonPath('props.data.result.pagination.total', 31);
        $this->get('/admin/reports?report=amounts&'.$query)->assertOk()
            ->assertJsonPath('props.data.result.kind', 'amounts')
            ->assertJsonPath('props.data.result.items.0.recordedTotalMinor', 310);
        $this->get('/admin/reports?report=customers')->assertOk()
            ->assertJsonPath('props.data.result.kind', 'customers')->assertJsonPath('props.data.result.items', []);
    }

    public function test_overview_and_unavailable_modules_never_invent_business_records_or_provider_success(): void
    {
        $this->signIn();
        $this->get('/admin?from=2026-11-01&to=2026-11-01')->assertOk()
            ->assertJsonPath('props.data.summary.tripCount', 1)
            ->assertJsonPath('props.data.summary.customerCount', 0)
            ->assertJsonPath('props.data.summary.recordedTotalMinor', 22025);
        $this->sql->table('settings')->insert(['key' => 'private.api_key', 'value' => 'secret-setting-must-not-leak']);
        $this->get('/admin/settings')->assertOk()->assertJsonPath('props.data.configured', false)
            ->assertJsonPath('props.data.support', ['phone' => null, 'templateEn' => null, 'templateEs' => null])
            ->assertDontSee('secret-setting-must-not-leak');
        $this->get('/admin/integrations')->assertOk()
            ->assertJsonPath('props.data.items.0.status', 'documentation_pending');
        foreach (['loyalty-ledger', 'audit-logs'] as $section) {
            $this->get('/admin/'.$section)->assertOk()->assertJsonPath('props.data.kind', 'unavailable');
        }
        $this->get('/admin/products')->assertOk()->assertJsonPath('component', 'Admin/BlackCard')
            ->assertJsonPath('props.data.kind', 'unavailable')->assertJsonMissingPath('props.data.customers');
        $this->get('/admin/campaigns-inbox')->assertOk()->assertJsonPath('props.data.kind', 'inbox_messages')
            ->assertJsonPath('props.data.ready', false)->assertJsonPath('props.data.items', []);
        Http::assertNothingSent();
    }

    #[DataProvider('invalidQueries')]
    public function test_invalid_get_filters_return_controlled_422_without_redirect_or_echoed_input(string $path, string $field): void
    {
        $this->signIn();
        $this->sql->enableQueryLog();
        $response = $this->get($path)->assertStatus(422)->assertJsonStructure(['message', 'errors' => [$field]]);
        $this->assertFalse($response->headers->has('Location'));
        $response->assertDontSee('secret-search-input');
        $this->assertOnlySelects();
    }

    public static function invalidQueries(): array
    {
        return [
            ['/admin/trips?page=0', 'page'],
            ['/admin/customers?per_page=1000', 'per_page'],
            ['/admin/trips?from=2026-01-01', 'to'],
            ['/admin/trips?status=secret-search-input', 'status'],
            ['/admin/reports?report=secret-search-input', 'report'],
            ['/admin/reports?report[]=trips', 'report'],
        ];
    }

    public function test_unknown_sections_return_404_and_driver_identity_is_denied_before_reads(): void
    {
        $this->signIn();
        $this->get('/admin/not-a-section')->assertNotFound();
        $this->actingAs(new CoreUser('1', 'Synthetic driver', 'driver', 'unused'), 'dashboard');
        $this->sql->enableQueryLog();
        $this->get('/admin/trips')->assertForbidden();
        $this->assertSame([], $this->sql->getQueryLog());
    }

    public function test_sql_failure_returns_safe_503_without_search_terms_or_fake_records(): void
    {
        $this->signIn();
        $this->sql->getSchemaBuilder()->drop('settings');
        $response = $this->get('/admin/settings?q=secret-search-input')->assertStatus(503);
        $response->assertDontSee('SQL')->assertDontSee('secret-search-input')->assertDontSee('Admin/LiveDashboard');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        // This failed query really contains the search binding; it must not escape.
        $this->sql->getSchemaBuilder()->rename('trips', 'unavailable_trips');
        $this->get('/admin/trips?q=secret-search-input')->assertStatus(503)
            ->assertDontSee('SQL')->assertDontSee('secret-search-input')->assertDontSee('Admin/LiveDashboard');
    }

    public function test_inexact_core_money_is_unavailable_instead_of_a_fictional_zero_amount(): void
    {
        $this->signIn();
        $this->sql->table('trips')->where('id', 1)->update(['total_amount' => 'not-an-exact-amount']);
        $this->get('/admin/trips')->assertStatus(503)->assertDontSee('not-an-exact-amount')
            ->assertDontSee('Admin/LiveDashboard');
    }

    private function signIn(): void
    {
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'synthetic-password'])->assertRedirect('/admin');
        Auth::forgetGuards();
        $version = app(HandleAdminInertiaRequests::class)->version(Request::create('/admin'));
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version ?? '']);
    }

    private function snapshot(): array
    {
        return collect(['users', 'customers', 'trips'])->mapWithKeys(fn ($table) => [$table => $this->sql->table($table)
            ->orderBy('id')->get()->map(fn ($row) => (array) $row)->all()])->all();
    }
}
