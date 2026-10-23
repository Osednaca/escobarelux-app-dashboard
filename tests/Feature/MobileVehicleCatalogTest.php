<?php

namespace Tests\Feature;

use App\Mobile\MobileUser;
use App\Mobile\Trips\CanonicalVehicleCatalog;
use EscobareLux\Core\Models\Customer;
use Illuminate\Database\Schema\Blueprint;
use Tests\Support\MobileSqlTestCase;

final class MobileVehicleCatalogTest extends MobileSqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require base_path('packages/core/database/migrations/2026_10_23_000003_create_mobile_vehicle_options.php'))->up();
        $this->sql->getSchemaBuilder()->create('suvs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('plate')->nullable();
            $table->string('photo_path')->nullable();
        });
        $this->sql->table('suvs')->insert([
            ['id' => 1, 'name' => 'SUV 1', 'plate' => 'PRIVATE', 'photo_path' => 'private/path.jpg'],
            ['id' => 2, 'name' => 'SUV 2', 'plate' => null, 'photo_path' => null],
        ]);
    }

    public function test_dry_run_then_publication_uses_only_real_known_metadata(): void
    {
        $catalog = new CanonicalVehicleCatalog;
        $before = json_encode($this->sql->table('suvs')->orderBy('id')->get());
        $this->assertSame(['source' => 2, 'existing' => 0, 'pending' => 2, 'created' => 0], $catalog->sync($this->sql));
        $this->assertSame(0, $this->sql->table('mobile_vehicle_options')->count());
        $this->assertSame(['source' => 2, 'existing' => 0, 'pending' => 0, 'created' => 2], $catalog->sync($this->sql, true));

        $this->sql->table('users')->insert(['id' => 11, 'name' => 'Synthetic', 'role' => 'customer']);
        $customer = new Customer(['name' => 'Synthetic', 'source' => 'mobile_app']);
        $customer->user_id = 11;
        $customer->save();
        $token = MobileUser::findOrFail(11)->createToken('test', ['mobile'])->plainTextToken;
        $response = $this->withToken($token)->getJson('/api/v1/vehicles')->assertOk()->assertJsonCount(2, 'data');
        $vehicles = collect($response->json('data'))->sortBy('id')->values();
        foreach ($vehicles as $offset => $vehicle) {
            $this->assertSame(['id' => 'suv_'.($offset + 1), 'name' => 'SUV '.($offset + 1), 'category' => 'suv',
                'description' => null, 'image_url' => null, 'passenger_capacity' => null,
                'carry_on_capacity' => null, 'checked_luggage_capacity' => null, 'available' => false], $vehicle);
        }
        $response->assertDontSee('PRIVATE')->assertDontSee('private/path');
        $this->assertSame($before, json_encode($this->sql->table('suvs')->orderBy('id')->get()));
        $this->getJson('/api/v1/configuration')->assertJsonPath('data.capabilities.quotes', false)
            ->assertJsonPath('data.capabilities.reservations', false);
    }

    public function test_rerun_preserves_enrichment_and_unpublication_without_rewriting_timestamps(): void
    {
        $catalog = new CanonicalVehicleCatalog;
        $catalog->sync($this->sql, true);
        $this->sql->table('mobile_vehicle_options')->where('id', 'suv_1')->update([
            'passenger_capacity' => 4, 'image_url' => 'https://example.test/verified.jpg',
            'description' => 'Operator verified', 'published' => false, 'available' => true,
        ]);
        $before = json_encode($this->sql->table('mobile_vehicle_options')->orderBy('id')->get());
        $this->assertSame(['source' => 2, 'existing' => 2, 'pending' => 0, 'created' => 0], $catalog->sync($this->sql, true));
        $this->assertSame($before, json_encode($this->sql->table('mobile_vehicle_options')->orderBy('id')->get()));
    }

    public function test_identifier_conflict_refuses_entire_publication(): void
    {
        $this->sql->table('mobile_vehicle_options')->insert(['id' => 'suv_2', 'name' => 'Unrelated', 'category' => 'sedan']);
        try {
            (new CanonicalVehicleCatalog)->sync($this->sql, true);
            $this->fail('Expected explicit conflict refusal.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('conflict', $exception->getMessage());
        }
        $this->assertSame(1, $this->sql->table('mobile_vehicle_options')->count());
        $this->assertFalse($this->sql->table('mobile_vehicle_options')->where('id', 'suv_1')->exists());
    }

    public function test_local_command_refuses_testing_environment_before_requesting_a_connection(): void
    {
        $before = $this->memoryManager->rejectedRequests;
        $this->artisan('mobile:catalog-vehicles', ['--publish' => true])
            ->expectsOutput('Refusing catalog publication outside the approved local Core target.')
            ->assertExitCode(1);
        $this->assertSame($before, $this->memoryManager->rejectedRequests);
        $this->assertSame(0, $this->sql->table('mobile_vehicle_options')->count());
    }
}
