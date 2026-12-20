<?php

namespace Tests\Feature\Properties;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\DemandPropertyMatch;
use App\Models\Property;
use App\Models\User;
use App\Support\DemandMatching;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PropertyMatchingTest extends TestCase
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
    public function test_guest_is_redirected_to_login(): void
    {
        $property = $this->makeProperty();

        $this->get(route('properties.matching', $property))
            ->assertRedirect(route('login'));
    }

    /** @test */
    public function test_property_detail_side_card_shows_real_counts_and_live_link(): void
    {
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $this->makeDemand();
        $this->makeDemand(['max_price' => 3_500_000_000]);

        $response = $this->actingAs($this->manager)->get(route('properties.show', $property));

        $response->assertOk();
        $response->assertSee('۱ تقاضای سازگار');
        $response->assertSee(route('properties.matching', $property), false);
        $response->assertDontSee('پس از فعال‌شدن ماژول درخواست‌ها');
    }

    /** @test */
    public function test_reverse_page_lists_only_active_demands_of_same_agency_section_and_deal(): void
    {
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $this->makeDemand();
        $this->makeDemand(['status' => Demand::STATUS_CLOSED]);
        $this->makeDemand(['deal_type' => Property::DEAL_RENT, 'min_price' => null, 'max_price' => null]);
        $this->makeDemand(['listing_section' => 'commercial']);
        Demand::factory()
            ->forAgency($this->otherAgency->id)
            ->create([
                'customer_id' => Customer::factory()->forAgency($this->otherAgency->id)->buyer()->create()->id,
                'assigned_user_id' => $this->manager->id,
                'min_price' => 3_000_000_000,
                'max_price' => 6_000_000_000,
            ]);

        $response = $this->actingAs($this->manager)->get(route('properties.matching', $property));

        $response->assertOk();
        $response->assertSee('۱ تقاضا بررسی شد');
    }

    /** @test */
    public function test_same_pair_yields_same_status_and_score_in_both_directions(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty(['sale_price' => 4_500_000_000, 'area_sqm' => 120]);

        $expected = DemandMatching::evaluate($demand, $property);

        $forward = $this->actingAs($this->manager)->get(route('demands.matching', $demand));
        $reverse = $this->actingAs($this->manager)->get(route('properties.matching', $property));

        $forward->assertOk();
        $reverse->assertOk();
        $forward->assertSee(DemandMatching::label($expected['status']));
        $reverse->assertSee(DemandMatching::label($expected['status']));
        $this->assertSame(
            DemandMatching::score($demand, $property),
            DemandMatching::evaluate($demand, $property)['score']
        );
    }

    /** @test */
    public function test_results_are_ordered_by_score_descending(): void
    {
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $low = $this->makeDemand(['customer_id' => $this->customerNamed('مشتری کم‌امتیاز')->id, 'max_price' => 4_000_000_000]);
        $high = $this->makeDemand(['customer_id' => $this->customerNamed('مشتری پرامتیاز')->id, 'min_price' => 1_000_000_000, 'max_price' => 6_000_000_000]);

        $response = $this->actingAs($this->manager)->get(route('properties.matching', $property));

        $response->assertOk();
        $this->assertGreaterThan(
            DemandMatching::score($low, $property),
            DemandMatching::score($high, $property)
        );
        $response->assertSeeInOrder(['مشتری پرامتیاز', 'مشتری کم‌امتیاز']);
    }

    /** @test */
    public function test_fresh_badge_appears_for_newer_property_and_hides_when_connected(): void
    {
        $now = now();
        $demand = $this->makeDemand(['created_at' => $now->copy()->subDay()]);
        $property = $this->makeProperty(['created_at' => $now->copy()->subHours(2)]);

        $this->actingAs($this->manager)
            ->get(route('demands.matching', $demand))
            ->assertOk()
            ->assertSee('ملک تازه')
            ->assertSee('data-fresh-count>۱<', false);

        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]))
            ->assertRedirect();

        $this->actingAs($this->manager)
            ->get(route('demands.matching', $demand))
            ->assertOk()
            ->assertDontSee('match-fresh-badge')
            ->assertDontSee('data-fresh-count>۱<', false);
    }

    /** @test */
    public function test_fresh_badge_is_absent_for_older_property_and_for_property_older_than_window(): void
    {
        $now = now();
        // ملکی که قبل از تقاضا ثبت شده نشان نمی‌گیرد.
        $demand = $this->makeDemand(['created_at' => $now->copy()->subHours(1)]);
        $this->makeProperty(['created_at' => $now->copy()->subDays(40)]);

        $this->actingAs($this->manager)
            ->get(route('demands.matching', $demand))
            ->assertOk()
            ->assertDontSee('match-fresh-badge');

        // ملکی که بعد از تقاضا ولی بیرون از پنجرهٔ تازگی ثبت شده نشان نمی‌گیرد.
        $oldDemand = $this->makeDemand(['created_at' => $now->copy()->subDays(30)]);
        $staleProperty = $this->makeProperty(['created_at' => $now->copy()->subDays(10)]);

        $this->actingAs($this->manager)
            ->get(route('demands.matching', $oldDemand))
            ->assertOk()
            ->assertDontSee('match-fresh-badge');

        $this->assertNotNull($staleProperty->id);
    }

    /** @test */
    public function test_overview_shows_fresh_count_next_to_three_way_stats(): void
    {
        $now = now();
        $demand = $this->makeDemand(['created_at' => $now->copy()->subDay()]);
        $this->makeProperty(['created_at' => $now->copy()->subHours(1), 'sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $response = $this->actingAs($this->manager)->get(route('matching.index'));

        $response->assertOk();
        $response->assertSee('ملک تازه');
        $response->assertSee('overview-stat--fresh', false);
        $this->assertNotNull($demand->id);
    }

    /** @test */
    public function test_connect_from_reverse_page_creates_match_with_agency_and_user(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $this->actingAs($this->manager)
            ->from(route('properties.matching', $property))
            ->post(route('demands.matching.connect', [$demand, $property]))
            ->assertRedirect(route('properties.matching', $property));

        $this->assertDatabaseHas('demand_property_match', [
            'agency_id' => $this->agency->id,
            'demand_id' => $demand->id,
            'property_id' => $property->id,
            'connected_by_user_id' => $this->manager->id,
        ]);
    }

    /** @test */
    public function test_reverse_page_connect_rejects_duplicate_closed_archived_and_mismatch(): void
    {
        $demand = $this->makeDemand();
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);

        $this->actingAs($this->manager)->post(route('demands.matching.connect', [$demand, $property]));
        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $property]))
            ->assertSessionHasErrors('matching');
        $this->assertSame(1, DemandPropertyMatch::query()->count());

        $closed = $this->makeDemand(['status' => Demand::STATUS_CLOSED]);
        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$closed, $property]))
            ->assertSessionHasErrors('matching');

        $archived = $this->makeProperty(['status' => Property::STATUS_ARCHIVED]);
        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$demand, $archived]))
            ->assertSessionHasErrors('matching');

        $mismatchDemand = $this->makeDemand(['max_price' => 3_000_000_000]);
        $expensive = $this->makeProperty(['sale_price' => 9_000_000_000, 'area_sqm' => 100]);
        $this->actingAs($this->manager)
            ->post(route('demands.matching.connect', [$mismatchDemand, $expensive]))
            ->assertSessionHasErrors('matching');

        $this->assertSame(1, DemandPropertyMatch::query()->count());
    }

    /** @test */
    public function test_other_agency_demand_is_invisible_and_other_agency_property_is_not_found(): void
    {
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $foreignDemand = Demand::factory()
            ->forAgency($this->otherAgency->id)
            ->create([
                'customer_id' => Customer::factory()->forAgency($this->otherAgency->id)->buyer()->create(['name' => 'مشتری آژانس دیگر'])->id,
                'assigned_user_id' => $this->manager->id,
                'min_price' => 3_000_000_000,
                'max_price' => 6_000_000_000,
            ]);

        $foreignProperty = Property::factory()->forAgency($this->otherAgency->id)->create();

        $response = $this->actingAs($this->manager)->get(route('properties.matching', $property));

        $response->assertOk();
        $response->assertDontSee('مشتری آژانس دیگر');
        $this->assertNotNull($foreignDemand->id);

        $this->actingAs($this->manager)
            ->get(route('properties.matching', $foreignProperty))
            ->assertNotFound();
    }

    /** @test */
    public function test_agent_with_own_scope_sees_only_own_demands(): void
    {
        $agent = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $colleague = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $property = $this->makeProperty(['assigned_user_id' => $agent->id, 'sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $this->makeDemand([
            'assigned_user_id' => $colleague->id,
            'customer_id' => $this->customerNamed('مشتری همکار')->id,
        ]);
        $this->makeDemand([
            'assigned_user_id' => $agent->id,
            'customer_id' => $this->customerNamed('مشتری خودم')->id,
        ]);

        $response = $this->actingAs($agent)->get(route('properties.matching', $property));

        $response->assertOk();
        $response->assertSee('مشتری خودم');
        $response->assertDontSee('مشتری همکار');
        $response->assertSee('۱ تقاضا بررسی شد');
    }

    /** @test */
    public function test_filters_narrow_demands_by_area_price_and_size(): void
    {
        $property = $this->makeProperty(['sale_price' => 4_000_000_000, 'area_sqm' => 100]);
        $this->makeDemand(['customer_id' => $this->customerNamed('مشتری الف')->id, 'area_name' => 'سعادت‌آباد']);
        $this->makeDemand(['customer_id' => $this->customerNamed('مشتری ب')->id, 'area_name' => 'ونک']);

        $response = $this->actingAs($this->manager)
            ->get(route('properties.matching', ['property' => $property, 'area' => 'ونک']));

        $response->assertOk();
        $response->assertSee('مشتری ب');
        $response->assertDontSee('مشتری الف');
        $response->assertSee('۱ تقاضا بررسی شد');
    }

    /** @test */
    public function test_property_matching_requires_property_access(): void
    {
        $colleague = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $agent = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $property = $this->makeProperty(['assigned_user_id' => $colleague->id]);

        $this->actingAs($agent)
            ->get(route('properties.matching', $property))
            ->assertForbidden();
    }

    private function customerNamed(string $name): Customer
    {
        return Customer::factory()->forAgency($this->agency->id)->buyer()->create(['name' => $name]);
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
