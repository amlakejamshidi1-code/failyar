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

class DemandTest extends TestCase
{
    use RefreshDatabase;

    private Agency $agency;

    private User $manager;

    private User $agent1;

    private User $agent2;

    private User $agentAgency;

    private Agency $otherAgency;

    private Customer $customer1;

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
        $this->agent1 = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $this->agent2 = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_OWN,
        ]);
        $this->agentAgency = User::factory()->create([
            'agency_id' => $this->agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
            'access_scope' => User::ACCESS_AGENCY,
        ]);

        $this->otherAgency = Agency::factory()->create(['property_code_seq' => 1000]);

        $this->customer1 = Customer::factory()
            ->forAgency($this->agency->id)
            ->buyer()
            ->create(['assigned_user_id' => $this->agent1->id]);
    }

    /** @test */
    public function test_manager_sees_all_demands_of_agency_only(): void
    {
        $mine = $this->makeDemand(['customer_id' => $this->customer1->id, 'assigned_user_id' => $this->agent2->id]);
        $otherCustomer = Customer::factory()->forAgency($this->otherAgency->id)->buyer()->create();
        Demand::factory()->forAgency($this->otherAgency->id)->create(['customer_id' => $otherCustomer->id]);

        $response = $this->actingAs($this->manager)->get(route('demands.index'));

        $response->assertOk();
        $response->assertSee($mine->customer->name);
        $response->assertDontSee($otherCustomer->name);
    }

    /** @test */
    public function test_agent_with_own_scope_sees_only_assigned_demands(): void
    {
        $mine = $this->makeDemand(['assigned_user_id' => $this->agent1->id]);
        $other = $this->makeDemand([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)->buyer()->create()->id,
            'assigned_user_id' => $this->agent2->id,
        ]);

        $response = $this->actingAs($this->agent1)->get(route('demands.index'));

        $response->assertOk();
        $response->assertSee($mine->customer->name);
        $response->assertDontSee($other->customer->name);
    }

    /** @test */
    public function test_agent_with_agency_scope_sees_all_demands(): void
    {
        $mine = $this->makeDemand(['assigned_user_id' => $this->agent1->id]);
        $other = $this->makeDemand([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)->buyer()->create()->id,
            'assigned_user_id' => $this->agent2->id,
        ]);

        $response = $this->actingAs($this->agentAgency)->get(route('demands.index'));

        $response->assertOk();
        $response->assertSee($mine->customer->name);
        $response->assertSee($other->customer->name);
    }

    /** @test */
    public function test_filters_narrow_the_demand_list(): void
    {
        $active = $this->makeDemand(['assigned_user_id' => $this->agent1->id]);
        $closed = $this->makeDemand([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)->buyer()->create(['name' => 'مشتری بسته'])->id,
            'assigned_user_id' => $this->agent1->id,
            'status' => Demand::STATUS_CLOSED,
        ]);

        $response = $this->actingAs($this->manager)->get(route('demands.index', ['status' => 'closed']));

        $response->assertOk();
        $response->assertSee($closed->customer->name);
        $response->assertDontSee($active->customer->name);
    }

    /** @test */
    public function test_manager_creates_demand_with_customer_agent_as_default(): void
    {
        $response = $this->actingAs($this->manager)->post(route('demands.store'), $this->payload());

        $response->assertRedirect(route('demands.index'));

        $demand = Demand::firstOrFail();

        $this->assertSame($this->agency->id, (int) $demand->agency_id);
        $this->assertSame($this->agent1->id, (int) $demand->assigned_user_id);
        $this->assertSame(Demand::STATUS_ACTIVE, $demand->status);
    }

    /** @test */
    public function test_agent_assigns_new_demand_to_self(): void
    {
        $response = $this->actingAs($this->agent1)->post(route('demands.store'), $this->payload());

        $response->assertRedirect(route('demands.index'));

        $this->assertSame(
            $this->agent1->id,
            (int) Demand::firstOrFail()->assigned_user_id
        );
    }

    /** @test */
    public function test_agent_cannot_choose_assigned_user(): void
    {
        $response = $this->actingAs($this->agent1)->post(route('demands.store'), $this->payload([
            'assigned_user_id' => $this->agent2->id,
        ]));

        $response->assertSessionHasErrors('assigned_user_id');
        $this->assertDatabaseCount('demands', 0);
    }

    /** @test */
    public function test_customer_of_another_agency_is_rejected(): void
    {
        $foreign = Customer::factory()->forAgency($this->otherAgency->id)->buyer()->create();

        $response = $this->actingAs($this->manager)->post(route('demands.store'), $this->payload([
            'customer_id' => $foreign->id,
        ]));

        $response->assertSessionHasErrors('customer_id');
        $this->assertDatabaseCount('demands', 0);
    }

    /** @test */
    public function test_range_validation_rejects_min_above_max(): void
    {
        $response = $this->actingAs($this->manager)->post(route('demands.store'), $this->payload([
            'min_price' => '9,000,000,000',
            'max_price' => '4,000,000,000',
        ]));

        $response->assertSessionHasErrors('max_price');
        $this->assertDatabaseCount('demands', 0);
    }

    /** @test */
    public function test_rent_fields_are_cleared_for_sale_demands(): void
    {
        $this->actingAs($this->manager)->post(route('demands.store'), $this->payload([
            'deal_type' => 'sale',
            'min_rent' => '10,000,000',
            'max_rent' => '20,000,000',
        ]))->assertRedirect(route('demands.index'));

        $demand = Demand::firstOrFail();

        $this->assertNull($demand->min_rent);
        $this->assertNull($demand->max_rent);
    }

    /** @test */
    public function test_manager_can_update_demand(): void
    {
        $demand = $this->makeDemand();

        $response = $this->actingAs($this->manager)->put(route('demands.update', $demand), $this->payload([
            'area_name' => 'ونک',
            'min_price' => '4,000,000,000',
            'max_price' => '7,000,000,000',
        ]));

        $response->assertRedirect(route('demands.index'));
        $this->assertSame('ونک', $demand->fresh()->area_name);
        $this->assertSame(4_000_000_000, $demand->fresh()->min_price);
    }

    /** @test */
    public function test_close_and_reopen_flip_status(): void
    {
        $demand = $this->makeDemand();

        $this->actingAs($this->manager)
            ->patch(route('demands.close', $demand), ['close_reason' => 'sold'])
            ->assertRedirect();

        $this->assertSame(Demand::STATUS_CLOSED, $demand->fresh()->status);
        $this->assertSame('sold', $demand->fresh()->close_reason);

        $this->actingAs($this->manager)
            ->patch(route('demands.reopen', $demand))
            ->assertRedirect();

        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);
        $this->assertNull($demand->fresh()->close_reason);
    }

    /** @test */
    public function test_delete_soft_deletes_demand(): void
    {
        $demand = $this->makeDemand();

        $this->actingAs($this->manager)
            ->delete(route('demands.destroy', $demand))
            ->assertRedirect(route('demands.index'));

        $this->assertSoftDeleted('demands', ['id' => $demand->id]);
    }

    /** @test */
    public function test_demand_of_another_agency_is_not_found(): void
    {
        $foreignCustomer = Customer::factory()->forAgency($this->otherAgency->id)->buyer()->create();
        $foreign = Demand::factory()->forAgency($this->otherAgency->id)->create([
            'customer_id' => $foreignCustomer->id,
        ]);

        $this->actingAs($this->manager)
            ->get(route('demands.edit', $foreign))
            ->assertNotFound();
    }

    /** @test */
    public function test_agent_cannot_edit_demand_of_another_agent(): void
    {
        $demand = $this->makeDemand(['assigned_user_id' => $this->agent2->id]);

        $this->actingAs($this->agent1)
            ->get(route('demands.edit', $demand))
            ->assertNotFound();
    }

    /** @test */
    public function test_agent_with_agency_scope_can_see_but_not_manage_colleague_demand(): void
    {
        $demand = $this->makeDemand(['assigned_user_id' => $this->agent2->id]);

        $this->actingAs($this->agentAgency)
            ->get(route('demands.edit', $demand))
            ->assertForbidden();

        $this->actingAs($this->agentAgency)
            ->patch(route('demands.close', $demand))
            ->assertForbidden();

        $this->assertSame(Demand::STATUS_ACTIVE, $demand->fresh()->status);
    }

    /** @test */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('demands.index'))->assertRedirect(route('login'));
    }

    /** @test */
    public function test_card_shows_connected_property_count_only_when_above_zero(): void
    {
        $connected = $this->makeDemand();
        $this->makeDemand([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)->buyer()->create(['name' => 'مشتری بی‌اتصال'])->id,
        ]);

        $this->connectProperty($connected, 2);

        $response = $this->actingAs($this->manager)->get(route('demands.index'));

        $response->assertOk();
        $response->assertSee('۲ ملک متصل');
        $response->assertSee(route('demands.matching', $connected), false);
        $response->assertDontSee('۰ ملک متصل');

        // فقط کارت تقاضای متصل ردیف «اتصال» دارد، نه هر دو کارت.
        $this->assertSame(1, substr_count($response->getContent(), 'ملک متصل'));
    }

    /** @test */
    public function test_archived_demand_shows_connected_count_without_a_dead_link(): void
    {
        $demand = $this->makeDemand();
        $this->connectProperty($demand, 1);
        $demand->delete();

        $response = $this->actingAs($this->manager)->get(route('demands.index', ['archived' => 1]));

        $response->assertOk();
        $response->assertSee('۱ ملک متصل');
        $response->assertDontSee(route('demands.matching', $demand), false);
    }

    /** @test */
    public function test_customer_detail_demand_tab_shows_connected_count(): void
    {
        $demand = $this->makeDemand();
        $this->connectProperty($demand, 3);

        $response = $this->actingAs($this->manager)->get(route('customers.show', $this->customer1));

        $response->assertOk();
        $response->assertSee('۳ ملک متصل');
    }

    /**
     * چند ملک هم‌بخش و هم‌نوع را به تقاضا متصل می‌کند.
     */
    private function connectProperty(Demand $demand, int $count): void
    {
        $properties = Property::factory()
            ->count($count)
            ->forAgency($this->agency->id)
            ->create([
                'listing_section' => $demand->listing_section,
                'deal_type' => $demand->deal_type,
            ]);

        foreach ($properties as $property) {
            $match = new DemandPropertyMatch;
            $match->agency_id = $this->agency->id;
            $match->demand_id = $demand->id;
            $match->property_id = $property->id;
            $match->connected_by_user_id = $this->agent1->id;
            $match->save();
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeDemand(array $overrides = []): Demand
    {
        return Demand::factory()
            ->forAgency($this->agency->id)
            ->create(array_merge([
                'customer_id' => $this->customer1->id,
                'assigned_user_id' => $this->agent1->id,
            ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $this->customer1->id,
            'listing_section' => 'residential',
            'deal_type' => 'sale',
            'property_type' => 'apartment',
            'min_price' => '3,000,000,000',
            'max_price' => '6,000,000,000',
            'min_area_sqm' => '80',
            'max_area_sqm' => '150',
            'area_name' => 'سعادت‌آباد',
            'notes' => 'تقاضای آزمون',
        ], $overrides);
    }
}
