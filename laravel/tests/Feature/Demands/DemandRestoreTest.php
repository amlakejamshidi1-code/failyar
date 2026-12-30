<?php

namespace Tests\Feature\Demands;

use App\Models\Customer;
use App\Models\Demand;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class DemandRestoreTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_manager_can_restore_archived_demand(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);
        $demand->delete();

        $this->assertSoftDeleted('demands', ['id' => $demand->id]);

        $this->actingAs($manager)
            ->patch(route('demands.restore', $demand))
            ->assertRedirect(route('demands.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('demands', ['id' => $demand->id, 'deleted_at' => null]);

        $this->actingAs($manager)
            ->get(route('demands.index'))
            ->assertOk()
            ->assertSee($customer->name);
    }

    public function test_archived_demand_is_hidden_by_default_and_visible_with_filter(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create(['name' => 'مشتری تقاضای بایگانی']);
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);
        $demand->delete();

        $this->actingAs($manager)
            ->get(route('demands.index'))
            ->assertOk()
            ->assertDontSee('مشتری تقاضای بایگانی');

        $this->actingAs($manager)
            ->get(route('demands.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('مشتری تقاضای بایگانی')
            ->assertSee('آرشیوشده');
    }

    public function test_archived_count_is_shown_next_to_the_archived_filter(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $first = $this->makeDemand($agency->id, $customer->id, $manager->id);
        $second = $this->makeDemand($agency->id, $customer->id, $manager->id);
        $first->delete();
        $second->delete();

        $this->actingAs($manager)
            ->get(route('demands.index'))
            ->assertOk()
            ->assertViewHas('archivedCount', 2)
            ->assertSee('شامل آرشیوها')
            ->assertSee('(۲)');
    }

    public function test_archived_count_is_agency_and_visibility_scoped(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $otherAgency = $this->createAgency();
        $otherManager = $this->createUser($otherAgency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $otherCustomer = Customer::factory()->forAgency($otherAgency->id)->buyer()->create();

        $otherAgentDemand = $this->makeDemand($agency->id, $customer->id, $otherManager->id);
        $otherAgentDemand->assigned_user_id = User::factory()->create([
            'agency_id' => $agency->id,
            'role' => User::ROLE_AGENT,
            'status' => User::STATUS_ACTIVE,
        ])->id;
        $otherAgentDemand->save();
        $otherAgentDemand->delete();

        $this->makeDemand($otherAgency->id, $otherCustomer->id, $otherManager->id)->delete();

        $this->actingAs($manager)
            ->get(route('demands.index'))
            ->assertOk()
            ->assertViewHas('archivedCount', 1);

        $this->actingAs($agent)
            ->get(route('demands.index'))
            ->assertOk()
            ->assertViewHas('archivedCount', 0)
            ->assertSee('(۰)');
    }

    public function test_agent_owner_can_restore_own_demand(): void
    {
        $agency = $this->createAgency();
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $demand = $this->makeDemand($agency->id, $customer->id, $agent->id);
        $demand->delete();

        $this->actingAs($agent)
            ->patch(route('demands.restore', $demand))
            ->assertRedirect(route('demands.index'));

        $this->assertDatabaseHas('demands', ['id' => $demand->id, 'deleted_at' => null]);
    }

    public function test_agent_without_ownership_gets_404_and_demand_stays_archived(): void
    {
        $agency = $this->createAgency();
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $other = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $demand = $this->makeDemand($agency->id, $customer->id, $owner->id);
        $demand->delete();

        $this->actingAs($other)
            ->patch(route('demands.restore', $demand))
            ->assertNotFound();

        $this->assertSoftDeleted('demands', ['id' => $demand->id]);
    }

    public function test_agent_with_agency_scope_but_no_ownership_gets_403(): void
    {
        $agency = $this->createAgency();
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $viewer = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_AGENCY]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $demand = $this->makeDemand($agency->id, $customer->id, $owner->id);
        $demand->delete();

        $this->actingAs($viewer)
            ->patch(route('demands.restore', $demand))
            ->assertForbidden();

        $this->assertSoftDeleted('demands', ['id' => $demand->id]);
    }

    public function test_demand_of_another_agency_returns_404_and_stays_archived(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $other = $this->createOtherAgencyWithUser(['role' => User::ROLE_MANAGER]);
        $foreignCustomer = Customer::factory()->forAgency($other['agency']->id)->buyer()->create();
        $foreign = $this->makeDemand($other['agency']->id, $foreignCustomer->id, $other['user']->id);
        $foreign->delete();

        $this->actingAs($manager)
            ->patch(route('demands.restore', $foreign))
            ->assertNotFound();

        $this->assertSoftDeleted('demands', ['id' => $foreign->id]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);
        $demand->delete();

        $this->patch(route('demands.restore', $demand))
            ->assertRedirect(route('login'));

        $this->assertSoftDeleted('demands', ['id' => $demand->id]);
    }

    public function test_restoring_an_active_demand_is_idempotent(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);

        $this->actingAs($manager)
            ->patch(route('demands.restore', $demand))
            ->assertRedirect(route('demands.index'))
            ->assertSessionHas('status', 'این تقاضا از قبل فعال است.');

        $this->assertDatabaseHas('demands', ['id' => $demand->id, 'deleted_at' => null]);
    }

    public function test_archived_card_shows_only_restore_action(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create(['name' => 'مشتری کارت آرشیو']);
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);
        $demand->delete();

        $response = $this->actingAs($manager)
            ->get(route('demands.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('آرشیوشده')
            ->assertSee('بازگردانی');

        // دکمه‌های مرده روی کارت آرشیوشده رندر نمی‌شوند.
        $response->assertDontSee('مشاهده تطبیق');
        $response->assertDontSee(route('demands.edit', $demand), false);
        $response->assertDontSee(route('demands.matching', $demand), false);
    }

    public function test_archived_demand_shows_name_when_its_customer_is_archived_too(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create(['name' => 'مشتری هم‌آرشیو']);
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);

        $demand->delete();
        $customer->delete();

        $this->actingAs($manager)
            ->get(route('demands.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('مشتری هم‌آرشیو')
            ->assertDontSee('مشتری نامشخص');
    }

    public function test_active_demand_with_archived_customer_shows_name_without_dead_link(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create(['name' => 'مشتری آرشیوشده']);
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);

        // تقاضا فعال می‌ماند، فقط مشتری آرشیو می‌شود (F1 بازبینی).
        $customer->delete();

        $response = $this->actingAs($manager)
            ->get(route('demands.index'))
            ->assertOk()
            ->assertSee('مشتری آرشیوشده')
            ->assertDontSee('مشتری نامشخص');

        // لینک مرده به صفحهٔ جزئیات مشتری آرشیوشده رندر نمی‌شود.
        $response->assertDontSee('href="'.route('customers.show', $customer->id).'"', false);
    }

    public function test_restore_requires_patch_method(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->buyer()->create();
        $demand = $this->makeDemand($agency->id, $customer->id, $manager->id);
        $demand->delete();

        $this->actingAs($manager)
            ->get(route('demands.restore', $demand))
            ->assertMethodNotAllowed();

        $this->assertSoftDeleted('demands', ['id' => $demand->id]);
    }

    private function makeDemand(int $agencyId, int $customerId, ?int $assignedUserId): Demand
    {
        return Demand::factory()
            ->forAgency($agencyId)
            ->create([
                'customer_id' => $customerId,
                'assigned_user_id' => $assignedUserId,
            ]);
    }
}
