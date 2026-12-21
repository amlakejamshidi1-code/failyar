<?php

namespace Tests\Feature\Demands;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\DemandPropertyMatch;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemandMatchingTest extends TestCase
{
    use RefreshDatabase;

    private Agency $agency;

    private User $manager;

    private Agency $otherAgency;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = Agency::factory()->create(['property_code_seq' => 1000]);
        $this->manager = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_MANAGER,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);
        $this->otherAgency = Agency::factory()->create(['property_code_seq' => 1000]);
        $this->customer = Customer::factory()->forAgency($this->agency->id)->buyer()->create();
    }

    /** @test */
    public function test_matching_page_shows_three_way_statuses_and_disables_mismatch(): void
    {
        $demand = $this->makeDemand();
        $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $this->makeProperty(['sale_price' => 9_000_000_000, 'area_sqm' => 100]);
        $this->makeProperty(['sale_price' => null, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)->get(route('demands.matching', $demand));

        $response->assertOk();
        $response->assertSee('مطابق');
        $response->assertSee('ناسازگار');
        $response->assertSee('نامشخص');
        $response->assertSee('اتصال (غیرفعال)');
    }

    /** @test */
    public function test_candidates_are_limited_to_same_section_and_deal_type(): void
    {
        $demand = $this->makeDemand();
        $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $this->makeProperty([
            'listing_section' => 'commercial',
            'sale_price' => 4_000_000_000,
            'area_sqm' => 100,
        ]);

        $response = $this->actingAs($this->manager)->get(route('demands.matching', $demand));

        $response->assertOk();
        $response->assertSee('۱ ملک بررسی شد');
    }

    /** @test */
    public function test_connect_creates_match_for_current_agency_and_user(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]));

        $response->assertRedirect();
        $this->assertDatabaseHas('demand_property_match', [
            'agency_id' => $this->agency->id,
            'demand_id' => $demand->id,
            'property_id' => $property->id,
            'connected_by_user_id' => $this->manager->id,
        ]);
    }

    /** @test */
    public function test_mismatched_property_cannot_be_connected(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty(['sale_price' => 90_000_000_000, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]));

        $response->assertSessionHasErrors('matching');
        $this->assertDatabaseCount('demand_property_match', 0);
    }

    /** @test */
    public function test_duplicate_connection_is_rejected(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]))
            ->assertRedirect();

        $response = $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]));

        $response->assertSessionHasErrors('matching');
        $this->assertSame(1, DemandPropertyMatch::query()->count());
    }

    /** @test */
    public function test_archived_property_cannot_be_connected(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty([
            'sale_price' => 4_000_000_000,
            'area_sqm' => 100,
            'status' => Property::STATUS_ARCHIVED,
        ]);

        $response = $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]));

        $response->assertSessionHasErrors('matching');
        $this->assertDatabaseCount('demand_property_match', 0);
    }

    /** @test */
    public function test_closed_demand_cannot_accept_connection(): void
    {
        $demand = $this->makeDemand(['status' => Demand::STATUS_CLOSED]);
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]));

        $response->assertSessionHasErrors('matching');
        $this->assertDatabaseCount('demand_property_match', 0);
    }

    /** @test */
    public function test_closed_demand_page_explains_and_disables_connect(): void
    {
        $demand = $this->makeDemand(['status' => Demand::STATUS_CLOSED]);
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)->get(route('demands.matching', $demand));

        $response->assertOk();
        $response->assertSee('این تقاضا بسته شده است');
        $response->assertSee('تقاضا بسته است');
        $response->assertDontSee(route('demands.matching.connect', [$demand, $property]), false);
    }

    /** @test */
    public function test_disconnect_removes_the_match(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]));

        $this->assertDatabaseCount('demand_property_match', 1);

        $this->actingAs($this->manager)
            ->delete(route('demands.matching.disconnect', [$demand, $property]))
            ->assertRedirect();

        $this->assertDatabaseCount('demand_property_match', 0);
    }

    /** @test */
    public function test_agent_cannot_connect_property_to_colleague_demand(): void
    {
        $agent = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);
        $colleague = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $demand = $this->makeDemand(['assigned_user_id' => $colleague->id]);
        $property = $this->makeProperty([
            'assigned_user_id' => $agent->id,
            'sale_price' => 4_000_000_000,
            'area_sqm' => 100,
        ]);

        $this->actingAs($agent)
            ->get(route('demands.matching', $demand))
            ->assertOk();

        $this->actingAs($agent)
            ->post(route('demands.matching.connect', [$demand, $property]))
            ->assertForbidden();

        $this->assertDatabaseCount('demand_property_match', 0);
    }

    /** @test */
    public function test_property_of_another_agency_is_not_found(): void
    {
        $demand = $this->makeDemand();
        $foreign = Property::factory()->forAgency($this->otherAgency->id)->create();

        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $foreign]))
            ->assertNotFound();
    }

    /** @test */
    public function test_overview_lists_open_demands_with_counts(): void
    {
        $open = $this->makeDemand();
        $this->makeDemand([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)->buyer()->create(['name' => 'مشتری بسته'])->id,
            'status' => Demand::STATUS_CLOSED,
        ]);
        $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)->get(route('matching.index'));

        $response->assertOk();
        $response->assertSee($open->customer->name);
        $response->assertDontSee('مشتری بسته');
        $response->assertSee('مشاهدهٔ تطبیق');
    }

    /** @test */
    public function test_overview_filter_keeps_only_demands_with_a_compatible_property(): void
    {
        $matched = $this->makeDemand();
        $unmatched = $this->makeDemand([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)
                ->buyer()->create(['name' => 'مشتری بدون کاندید'])->id,
            'min_price' => 20_000_000_000,
            'max_price' => 30_000_000_000,
        ]);
        $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)
            ->get(route('matching.index', ['compatible' => 1]));

        $response->assertOk();
        $response->assertSee('فقط تقاضاهای دارای ملک سازگار');
        $response->assertSee($matched->customer->name);
        $response->assertDontSee($unmatched->customer->name);
    }

    /** @test */
    public function test_overview_filter_ignores_demands_with_only_unknown_properties(): void
    {
        $demand = $this->makeDemand();
        $this->makeProperty(['sale_price' => null, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)
            ->get(route('matching.index', ['compatible' => 1]));

        $response->assertOk();
        $response->assertSee('تقاضایی با ملک سازگار پیدا نشد.');
        $response->assertDontSee($demand->customer->name);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeDemand(array $overrides = []): Demand
    {
        return Demand::factory()
            ->forAgency($this->agency->id)
            ->create(array_merge([
                'customer_id' => $this->customer->id,
                'assigned_user_id' => $this->manager->id,
                'min_price' => 3_000_000_000,
                'max_price' => 6_000_000_000,
                'min_area_sqm' => 80,
                'max_area_sqm' => 150,
            ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeProperty(array $overrides = []): Property
    {
        return Property::factory()
            ->forAgency($this->agency->id)
            ->create(array_merge([
                'assigned_user_id' => $this->manager->id,
            ], $overrides));
    }
}
