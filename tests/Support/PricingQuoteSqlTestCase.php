<?php

namespace Tests\Support;

use App\Mobile\MobileUser;
use App\Pricing\Catalog\PricingCatalog;
use EscobareLux\Core\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;

abstract class PricingQuoteSqlTestCase extends MobileSqlTestCase
{
    protected string $pricingToken;

    protected int $pricingCustomerId;

    protected bool $geographyFailure = false;

    protected bool $pricingRevisionRace = false;

    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('packages/core/database/migrations/2026_10_23_000003_create_mobile_vehicle_options.php'))->up();
        $this->sql->getSchemaBuilder()->create('trips', function (Blueprint $table) {
            $table->id();
            foreach (['user_id', 'created_by_user_id', 'customer_id', 'suv_id', 'passenger_count', 'carry_on_luggage', 'checked_luggage'] as $field) {
                $table->unsignedBigInteger($field)->nullable();
            }
            foreach (['trip_number', 'client_name', 'client_phone', 'client_email', 'created_via', 'trip_type',
                'pickup_address', 'dropoff_address', 'current_status', 'payment_status', 'stops', 'assignment_status',
                'date', 'pickup_time', 'dropoff_time', 'suv_number', 'payment_type', 'payment_method', 'metadata', 'flight_number', 'notes'] as $field) {
                $table->string($field)->nullable();
            }
            $table->dateTime('scheduled_at')->nullable();
            $table->decimal('base_fare', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('tip_amount', 10, 2)->default(0);
            $table->timestamps();
        });
        $this->sql->getSchemaBuilder()->create('trip_number_sequences', function (Blueprint $table) {
            $table->string('sequence_key')->primary();
            $table->unsignedBigInteger('last_number');
            $table->timestamps();
        });
        (require base_path('packages/core/database/migrations/2026_10_23_000005_enable_manual_trip_requests.php'))->up();
        (require base_path('packages/core/database/migrations/2026_11_23_000007_create_pricing_engine_tables.php'))->up();
        $this->sql->table('users')->insert(['id' => 12, 'name' => 'Synthetic administrator', 'role' => 'admin']);
        $this->pricingToken = $this->customerToken(11);
        $this->pricingCustomerId = (int) Customer::where('user_id', 11)->value('id');
        $this->sql->table('mobile_vehicle_options')->insert(['id' => 'suv_1', 'name' => 'Synthetic SUV',
            'category' => 'suv', 'published' => true, 'available' => false, 'passenger_capacity' => 6,
            'carry_on_capacity' => 6, 'checked_luggage_capacity' => 6]);
        app(PricingCatalog::class)->save('rates', ['category' => 'suv', 'price_per_mile_minor' => 700,
            'minimum_trip_minor' => 7900, 'price_per_hour_minor' => 9000, 'minimum_hours' => 3,
            'currency' => 'USD', 'is_active' => true], 12);
        config(['mobile.google_places_key' => 'synthetic-pricing-secret']);
        $this->fakeGeography();
    }

    protected function customerToken(int $id): string
    {
        $this->sql->table('users')->insert(['id' => $id, 'name' => 'Synthetic customer '.$id, 'role' => 'customer']);
        $customer = new Customer(['name' => 'Synthetic customer '.$id, 'source' => 'mobile_app']);
        $customer->user_id = $id;
        $customer->save();

        return MobileUser::findOrFail($id)->createToken('pricing-test', ['mobile'])->plainTextToken;
    }

    protected function quotePayload(): array
    {
        $place = fn ($id) => ['address' => 'Google enriched private address', 'place_id' => $id, 'latitude' => null, 'longitude' => null];

        return ['service_type' => 'point_to_point', 'scheduled_at' => '2099-01-01T09:00:00Z',
            'timezone' => 'America/Los_Angeles', 'pickup' => $place('origin'), 'dropoff' => $place('destination'),
            'vehicle_option_id' => 'suv_1', 'passenger_count' => 2, 'carry_on_luggage' => 1, 'checked_luggage' => 0];
    }

    protected function fakeGeography(): void
    {
        Http::fake([
            'places.googleapis.com/*' => function ($request) {
                $this->assertSame(0, $this->sql->transactionLevel(), 'Provider work occurred inside a database transaction.');
                if ($this->geographyFailure) {
                    return Http::response(['error' => ['message' => 'sensitive-provider-content']], 429);
                }

                return Http::response(['id' => basename($request->url()), 'formattedAddress' => 'Google enriched private address',
                    'location' => ['latitude' => 34.0123, 'longitude' => -118.4567],
                    'addressComponents' => [['types' => ['country'], 'shortText' => 'US'],
                        ['types' => ['postal_code'], 'longText' => '90045']]]);
            },
            'routes.googleapis.com/*' => function () {
                $this->assertSame(0, $this->sql->transactionLevel(), 'Provider work occurred inside a database transaction.');
                if ($this->pricingRevisionRace) {
                    $this->sql->table('pricing_revisions')->where('id', 1)->increment('revision');
                }

                return Http::response(['routes' => [['distanceMeters' => 32187, 'duration' => '1500s']]]);
            },
        ]);
    }
}
