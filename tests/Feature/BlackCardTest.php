<?php

namespace Tests\Feature;

use App\Membership\BlackCardService;
use App\Mobile\MobileUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Validation\ValidationException;
use Tests\Support\MobileSqlTestCase;

final class BlackCardTest extends MobileSqlTestCase
{
    private BlackCardService $service;

    private int $admin;

    private int $customer;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BlackCardService;
        $this->admin = $this->sql->table('users')->insertGetId(['role' => 'admin']);
        [$this->customer, $this->headers] = $this->account();
        $this->sql->getSchemaBuilder()->create('trips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id');
            $table->string('current_status');
        });
    }

    public function test_mobile_separates_missing_schema_and_no_membership_and_scopes_the_read(): void
    {
        $this->getJson('/api/v1/black-card')->assertUnauthorized();
        $this->getJson('/api/v1/black-card', $this->headers)->assertStatus(503)->assertJsonPath('error.code', 'integration_unavailable');
        $this->installCards();
        $this->getJson('/api/v1/black-card', $this->headers)->assertOk()->assertJsonPath('data', null);
        $plan = $this->service->savePlan(null, 'Black Card', 20);
        $this->service->assign($this->customer, $plan, $this->admin);
        $card = $this->getJson('/api/v1/black-card', $this->headers)->assertOk()
            ->assertJsonPath('data.status', 'active')->assertJsonPath('data.plan_name', 'Black Card')
            ->assertJsonPath('data.trips_total', 20)->assertJsonPath('data.trips_used', 0)
            ->assertJsonPath('data.trips_remaining', 20)->json('data');
        $this->assertMatchesRegularExpression('/^EL-[A-Z0-9]{12}$/D', $card['member_number']);
        $this->assertSame(now('America/Los_Angeles')->toDateString(), $card['member_since']);
        [, $other] = $this->account();
        $this->getJson('/api/v1/black-card?customer_id='.$this->customer, $other)->assertOk()->assertJsonPath('data', null);
    }

    public function test_only_owned_completed_trips_can_use_a_unit_and_replay_preserves_history(): void
    {
        $this->installCards();
        $plan = $this->service->savePlan(null, 'Private', 2);
        $id = $this->service->assign($this->customer, $plan, $this->admin);
        $this->rejects('customer_id', fn () => $this->service->assign($this->customer, $plan, $this->admin));
        [$other] = $this->account();
        $foreign = $this->trip($other);
        $pending = $this->trip($this->customer, 'scheduled');
        $this->rejects('trip_id', fn () => $this->service->consume($id, $foreign, $this->admin));
        $this->rejects('trip_id', fn () => $this->service->consume($id, $pending, $this->admin));
        $first = $this->trip($this->customer);
        $this->service->consume($id, $first, $this->admin);
        $this->service->consume($id, $first, $this->admin);
        $this->assertSame(1, $this->service->forCustomer($this->customer)['trips_remaining']);
        $final = $this->trip($this->customer, 'document_uploaded');
        $this->service->consume($id, $final, $this->admin);
        $this->sql->table('trips')->where('id', $final)->delete();
        $this->service->consume($id, $final, $this->admin);
        $card = $this->service->forCustomer($this->customer);
        $this->assertSame('exhausted', $card['status']);
        $this->assertSame(2, $card['trips_used']);
        $this->assertSame(0, $card['trips_remaining']);
        $unused = $this->trip($this->customer);
        $this->rejects('assignment_id', fn () => $this->service->consume($id, $unused, $this->admin));
        $newId = $this->service->assign($this->customer, $plan, $this->admin, $card['member_number']);
        $this->rejects('trip_id', fn () => $this->service->consume($newId, $first, $this->admin));
    }

    public function test_snapshot_preserves_first_join_date_and_an_old_form_cannot_issue_another_card(): void
    {
        $this->installCards();
        $this->travelTo(now('America/Los_Angeles')->setDate(2026, 10, 5));
        $plan = $this->service->savePlan(null, 'Original', 3);
        $id = $this->service->assign($this->customer, $plan, $this->admin);
        $this->service->savePlan($plan, 'New allocation', 40);
        $old = $this->service->forCustomer($this->customer);
        $this->assertSame('Original', $old['plan_name']);
        $this->assertSame(3, $old['trips_total']);
        $this->service->consume($id, $this->trip($this->customer), $this->admin);
        $this->service->cancel($id, $this->admin);
        $this->service->cancel($id, $this->admin);
        $cancelled = $this->service->forCustomer($this->customer);
        $this->assertSame('cancelled', $cancelled['status']);
        $this->assertSame(1, $cancelled['trips_used']);
        $this->assertSame(0, $cancelled['trips_remaining']);
        $this->rejects('customer_id', fn () => $this->service->assign($this->customer, $plan, $this->admin));
        $this->travel(2)->months();
        $this->service->assign($this->customer, $plan, $this->admin, $old['member_number']);
        $new = $this->service->forCustomer($this->customer);
        $this->assertNotSame($old['member_number'], $new['member_number']);
        $this->assertSame('2026-10-05', $new['member_since']);
        $this->assertSame('New allocation', $new['plan_name']);
        $this->assertSame(40, $new['trips_remaining']);
    }

    public function test_plan_validation_and_staff_role(): void
    {
        $this->installCards();
        $this->rejects('name', fn () => $this->service->savePlan(null, '  ', 1));
        $this->rejects('trips_total', fn () => $this->service->savePlan(null, 'Black', 0));
        $this->rejects('trips_total', fn () => $this->service->savePlan(null, 'Black', 65536));
        $plan = $this->service->savePlan(null, 'Black', 1);
        $nonAdmin = (int) $this->sql->table('customers')->where('id', $this->customer)->value('user_id');
        $this->rejects('administrator', fn () => $this->service->assign($this->customer, $plan, $nonAdmin));
        $this->assertNull($this->service->forCustomer($this->customer));
    }

    private function installCards(): void
    {
        (require base_path('packages/core/database/migrations/2026_11_27_000008_create_black_card_tables.php'))->up();
    }

    private function account(): array
    {
        $user = $this->sql->table('users')->insertGetId(['role' => 'customer']);
        $customer = $this->sql->table('customers')->insertGetId(['name' => 'Test member', 'user_id' => $user]);
        $token = MobileUser::findOrFail($user)->createToken('card-test', ['mobile'])->plainTextToken;

        return [$customer, ['Authorization' => 'Bearer '.$token]];
    }

    private function trip(int $customer, string $status = 'trip_complete'): int
    {
        return $this->sql->table('trips')->insertGetId(['customer_id' => $customer, 'current_status' => $status]);
    }

    private function rejects(string $key, callable $operation): void
    {
        try {
            $operation();
            $this->fail('Expected a validation error for '.$key);
        } catch (ValidationException $error) {
            $this->assertArrayHasKey($key, $error->errors());
        }
    }
}
