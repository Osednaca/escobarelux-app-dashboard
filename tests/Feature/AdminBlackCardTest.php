<?php

namespace Tests\Feature;

use App\Auth\CoreUser;
use App\Http\Middleware\HandleAdminInertiaRequests;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Tests\Support\AdminReadSqlTestCase;

final class AdminBlackCardTest extends AdminReadSqlTestCase
{
    private const URL = '/admin/products';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->sql->getSchemaBuilder()->table('users', fn (Blueprint $table) => $table->string('role')->default('driver'));
        $this->sql->table('users')->where('id', 1)->update(['role' => 'admin']);
        (require base_path('packages/core/database/migrations/2026_11_27_000008_create_black_card_tables.php'))->up();
    }

    private function admin(): void
    {
        $this->actingAs(new CoreUser('1', 'Synthetic administrator', 'admin', 'unused'), 'dashboard');
        $version = app(HandleAdminInertiaRequests::class)->version(Request::create(self::URL));
        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version ?? '']);
    }

    public function test_only_current_administrators_can_manage_cards(): void
    {
        $this->get(self::URL)->assertRedirect('/admin/login');
        $this->post(self::URL.'/assignments')->assertRedirect('/admin/login');
        $this->actingAs(new CoreUser('1', 'Driver', 'driver', 'unused'), 'dashboard');
        $this->get(self::URL)->assertForbidden();
        foreach (['plans', 'assignments', 'assignments/1/usage', 'assignments/1/cancel'] as $path) {
            $this->post(self::URL.'/'.$path)->assertForbidden();
        }
        $this->put(self::URL.'/plans/1')->assertForbidden();
        $this->admin();
        $this->sql->table('users')->where('id', 1)->update(['role' => 'driver']);
        $this->post(self::URL.'/plans', ['name' => 'Black', 'trips_total' => 20])->assertForbidden();
        $this->assertSame(0, $this->sql->table('black_card_plans')->count());
    }

    public function test_staff_can_create_edit_assign_view_use_and_close_a_card(): void
    {
        $this->admin();
        $customer = $this->sql->table('customers')->insertGetId(['name' => 'Example Member', 'email' => 'member@example.test']);
        $this->sql->table('customers')->insert(['name' => 'Different person']);
        $page = self::URL.'?q=Example&customer='.$customer;
        $this->from($page);
        $this->post(self::URL.'/plans', ['name' => 'Black Card', 'trips_total' => 10])->assertRedirect($page)->assertSessionHas('success');
        $plan = $this->sql->table('black_card_plans')->value('id');
        $this->put(self::URL.'/plans/'.$plan, ['name' => 'Black Card', 'trips_total' => 20])->assertRedirect($page);
        $this->post(self::URL.'/assignments', ['customer_id' => $customer, 'plan_id' => $plan])->assertRedirect($page);
        $assignment = $this->sql->table('black_card_assignments')->value('id');
        $usage = self::URL.'/assignments/'.$assignment.'/usage';
        $this->sql->table('trips')->where('id', 1)->update(['customer_id' => $customer]);
        $tripIds = [1];
        for ($i = 0; $i < 2; $i++) {
            $tripIds[] = $this->insertTrip(['customer_id' => $customer]);
        }
        foreach ($tripIds as $trip) {
            $this->post($usage, ['trip_id' => $trip])->assertRedirect($page)->assertSessionHas('success');
        }
        $this->post($usage, ['trip_id' => 1])->assertRedirect($page);
        $this->sql->table('trips')->where('id', end($tripIds))->delete();
        $this->get($page)->assertOk()->assertJsonPath('component', 'Admin/BlackCard')
            ->assertJsonPath('props.data.customer.name', 'Example Member')->assertJsonCount(1, 'props.data.customers')
            ->assertJsonPath('props.data.card.plan_name', 'Black Card')->assertJsonPath('props.data.card.trips_total', 20)
            ->assertJsonPath('props.data.card.trips_used', 3)->assertJsonPath('props.data.card.trips_remaining', 17)
            ->assertJsonCount(3, 'props.data.card.recent_usage')->assertJsonPath('props.data.card.recent_usage.0.trip_id', (string) end($tripIds))
            ->assertJsonStructure(['props' => ['data' => ['card' => ['recent_usage' => [['recorded_at']]]]]]);
        $this->post(self::URL.'/assignments/'.$assignment.'/cancel')->assertRedirect($page);
        $this->get($page)->assertOk()->assertJsonPath('props.data.card.status', 'cancelled')
            ->assertJsonPath('props.data.card.trips_remaining', 0)->assertJsonPath('props.data.card.trips_used', 3);
    }

    public function test_invalid_input_and_unavailable_schema_yield_actionable_form_or_page_states(): void
    {
        $this->admin();
        $this->get(self::URL.'?customer=invalid')->assertStatus(422)->assertJsonStructure(['errors' => ['customer']]);
        $this->get(self::URL.'?customer=37')->assertOk()->assertJsonPath('props.data.customerMissing', true);
        $this->postJson(self::URL.'/plans', ['name' => 'Black', 'trips_total' => -1])->assertUnprocessable()->assertJsonValidationErrors('trips_total');
        $this->postJson(self::URL.'/assignments', ['customer_id' => 99, 'plan_id' => 1])->assertUnprocessable()->assertJsonValidationErrors('customer_id');
        $this->sql->getSchemaBuilder()->drop('black_card_trip_usages');
        $this->get(self::URL)->assertOk()->assertJsonPath('props.data.kind', 'unavailable')
            ->assertJsonMissingPath('props.data.plans')->assertDontSee('SQLSTATE');
    }
}
