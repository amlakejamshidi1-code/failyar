<?php

namespace Tests\Feature\FollowUps;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\FollowUp;
use App\Models\User;
use App\Support\FollowUpOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class FollowUpTest extends TestCase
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
    #[Test]
    public function it_creates_a_follow_up_and_redirects_to_its_month(): void
    {
        $response = $this->actingAs($this->manager)->post(route('follow-ups.store'), [
            'type' => 'call',
            'due_date' => '۱۴۰۵/۰۹/۲۱',
            'due_time' => '۰۹:۳۰',
            'customer_id' => $this->customer1->id,
            'result' => 'یادداشت اولیه',
        ]);

        $response->assertRedirect(route('calendar.index', ['month' => '1405-09']));

        $this->assertDatabaseHas('follow_ups', [
            'agency_id' => $this->agency->id,
            'customer_id' => $this->customer1->id,
            'assigned_user_id' => $this->agent1->id,
            'type' => 'call',
            'due_at' => '2026-12-12 06:00:00',
            'completed_at' => null,
        ]);
    }

    /** @test */
    #[Test]
    public function an_agent_owns_the_follow_up_he_creates(): void
    {
        $this->actingAs($this->agent1)->post(route('follow-ups.store'), [
            'type' => 'meeting',
            'due_date' => '۱۴۰۵/۰۹/۲۲',
            'due_time' => '۱۰:۰۰',
        ])->assertRedirect();

        $this->assertDatabaseHas('follow_ups', [
            'agency_id' => $this->agency->id,
            'assigned_user_id' => $this->agent1->id,
            'type' => 'meeting',
        ]);
    }

    /** @test */
    #[Test]
    public function it_rejects_an_invalid_shamsi_date(): void
    {
        $this->actingAs($this->manager)
            ->from(route('follow-ups.create'))
            ->post(route('follow-ups.store'), [
                'type' => 'call',
                'due_date' => '۱۴۰۵/۱۳/۴۰',
                'due_time' => '۰۹:۳۰',
            ])
            ->assertSessionHasErrors('due_date');

        $this->assertDatabaseCount('follow_ups', 0);
    }

    /** @test */
    #[Test]
    public function it_rejects_an_unknown_type(): void
    {
        $this->actingAs($this->manager)
            ->from(route('follow-ups.create'))
            ->post(route('follow-ups.store'), [
                'type' => 'telegram',
                'due_date' => '۱۴۰۵/۰۹/۲۱',
            ])
            ->assertSessionHasErrors('type');

        $this->assertDatabaseCount('follow_ups', 0);
    }

    /** @test */
    #[Test]
    public function it_rejects_a_demand_of_another_customer(): void
    {
        $otherCustomer = Customer::factory()
            ->forAgency($this->agency->id)
            ->create(['assigned_user_id' => $this->agent1->id]);

        $demand = Demand::factory()->forAgency($this->agency->id)->create([
            'customer_id' => $otherCustomer->id,
            'assigned_user_id' => $this->agent1->id,
        ]);

        $this->actingAs($this->manager)
            ->from(route('follow-ups.create'))
            ->post(route('follow-ups.store'), [
                'type' => 'call',
                'due_date' => '۱۴۰۵/۰۹/۲۱',
                'customer_id' => $this->customer1->id,
                'demand_id' => $demand->id,
            ])
            ->assertSessionHasErrors('demand_id');
    }

    /** @test */
    #[Test]
    public function it_updates_a_follow_up(): void
    {
        $followUp = $this->makeFollowUp();

        $this->actingAs($this->manager)->put(route('follow-ups.update', $followUp), [
            'type' => 'note',
            'due_date' => '۱۴۰۵/۱۰/۰۲',
            'due_time' => '۱۱:۱۵',
        ])->assertRedirect(route('calendar.index', ['month' => '1405-10']));

        $this->assertDatabaseHas('follow_ups', [
            'id' => $followUp->id,
            'type' => 'note',
            'due_at' => '2026-12-23 07:45:00',
        ]);
    }

    /** @test */
    #[Test]
    public function completing_requires_a_result_and_sets_the_completion_time(): void
    {
        $followUp = $this->makeFollowUp();

        $this->actingAs($this->manager)
            ->from(route('follow-ups.edit', $followUp))
            ->patch(route('follow-ups.complete', $followUp), ['result' => ''])
            ->assertSessionHasErrors('result');

        $this->assertDatabaseHas('follow_ups', ['id' => $followUp->id, 'completed_at' => null]);

        $this->actingAs($this->manager)
            ->patch(route('follow-ups.complete', $followUp), ['result' => 'تماس انجام شد'])
            ->assertRedirect();

        $this->assertDatabaseHas('follow_ups', [
            'id' => $followUp->id,
            'result' => 'تماس انجام شد',
        ]);

        $this->assertNotNull($followUp->fresh()?->completed_at);
    }

    /** @test */
    #[Test]
    public function reopening_clears_the_completion_time_and_keeps_the_result(): void
    {
        $followUp = $this->makeFollowUp(['completed_at' => now(), 'result' => 'نتیجهٔ قبلی']);

        $this->actingAs($this->manager)
            ->patch(route('follow-ups.reopen', $followUp))
            ->assertRedirect();

        $fresh = $followUp->fresh();

        $this->assertNull($fresh?->completed_at);
        $this->assertSame('نتیجهٔ قبلی', $fresh?->result);
    }

    /** @test */
    #[Test]
    public function it_deletes_a_follow_up(): void
    {
        $followUp = $this->makeFollowUp();

        $this->actingAs($this->manager)
            ->delete(route('follow-ups.destroy', $followUp))
            ->assertRedirect(route('calendar.index'));

        $this->assertDatabaseCount('follow_ups', 0);
    }

    /** @test */
    #[Test]
    public function another_agency_follow_up_is_not_found(): void
    {
        $otherCustomer = Customer::factory()->forAgency($this->otherAgency->id)->create();
        $foreign = FollowUp::factory()
            ->forAgency($this->otherAgency->id)
            ->assignedTo($this->manager->id)
            ->create(['customer_id' => $otherCustomer->id]);

        $this->actingAs($this->manager)
            ->get(route('follow-ups.edit', $foreign))
            ->assertNotFound();

        $this->actingAs($this->manager)
            ->put(route('follow-ups.update', $foreign), [
                'type' => 'call',
                'due_date' => '۱۴۰۵/۰۹/۲۱',
            ])
            ->assertNotFound();
    }

    /** @test */
    #[Test]
    public function an_agent_cannot_open_a_colleagues_follow_up(): void
    {
        $followUp = $this->makeFollowUp(['assigned_user_id' => $this->agent2->id]);

        $this->actingAs($this->agent1)
            ->get(route('follow-ups.edit', $followUp))
            ->assertNotFound();
    }

    /** @test */
    #[Test]
    public function an_agency_scoped_agent_can_view_but_not_edit_a_colleagues_follow_up(): void
    {
        $followUp = $this->makeFollowUp(['assigned_user_id' => $this->agent1->id]);

        $this->actingAs($this->agentAgency)
            ->get(route('follow-ups.edit', $followUp))
            ->assertForbidden();

        $this->actingAs($this->agentAgency)
            ->patch(route('follow-ups.complete', $followUp), ['result' => 'تلاش غیرمجاز'])
            ->assertForbidden();
    }

    /** @test */
    #[Test]
    public function the_create_form_preselects_the_query_customer(): void
    {
        $this->actingAs($this->manager)
            ->get(route('follow-ups.create', ['customer_id' => $this->customer1->id]))
            ->assertOk()
            ->assertSee($this->customer1->name)
            ->assertSee('value="'.$this->customer1->id.'" selected', false);
    }

    /** @test */
    #[Test]
    public function the_types_match_the_supported_options(): void
    {
        $this->assertSame(['call', 'message', 'meeting', 'note'], FollowUpOptions::typeKeys());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeFollowUp(array $overrides = []): FollowUp
    {
        return FollowUp::factory()
            ->forAgency($this->agency->id)
            ->assignedTo($this->agent1->id)
            ->create(array_merge([
                'customer_id' => $this->customer1->id,
                'type' => 'call',
                'due_at' => '2026-12-12 06:00:00',
            ], $overrides));
    }
}
