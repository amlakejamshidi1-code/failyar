<?php

namespace Tests\Feature\Customers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class CustomerRestoreTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_manager_can_restore_archived_customer(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'مشتری بازگشتی']);
        $customer->delete();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);

        $this->actingAs($manager)
            ->patch(route('customers.restore', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deleted_at' => null]);

        $this->actingAs($manager)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('مشتری بازگشتی');
    }

    public function test_archived_customer_is_hidden_by_default_and_visible_with_filter(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $archived = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'مشتری بایگانی']);
        $archived->delete();

        $this->actingAs($manager)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee('مشتری بایگانی');

        $this->actingAs($manager)
            ->get(route('customers.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('مشتری بایگانی')
            ->assertSee('آرشیوشده');
    }

    public function test_agent_owner_can_restore_own_customer(): void
    {
        $agency = $this->createAgency();
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->assignedTo($agent)->create();
        $customer->delete();

        $this->actingAs($agent)
            ->patch(route('customers.restore', $customer))
            ->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deleted_at' => null]);
    }

    public function test_agent_without_ownership_gets_404_and_record_stays_archived(): void
    {
        $agency = $this->createAgency();
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $other = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->assignedTo($owner)->create();
        $customer->delete();

        $this->actingAs($other)
            ->patch(route('customers.restore', $customer))
            ->assertNotFound();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_agent_with_agency_scope_but_no_ownership_gets_403(): void
    {
        $agency = $this->createAgency();
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $viewer = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_AGENCY]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->assignedTo($owner)->create();
        $customer->delete();

        $this->actingAs($viewer)
            ->patch(route('customers.restore', $customer))
            ->assertForbidden();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_customer_of_another_agency_returns_404_and_stays_archived(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $other = $this->createOtherAgencyWithUser(['role' => User::ROLE_MANAGER]);
        $foreign = Customer::factory()->forAgency($other['agency']->id)->owner()->create();
        $foreign->delete();

        $this->actingAs($manager)
            ->patch(route('customers.restore', $foreign))
            ->assertNotFound();

        $this->assertSoftDeleted('customers', ['id' => $foreign->id]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $agency = $this->createAgency();
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create();
        $customer->delete();

        $this->patch(route('customers.restore', $customer))
            ->assertRedirect(route('login'));

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_restoring_an_active_customer_is_idempotent(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create();

        $this->actingAs($manager)
            ->patch(route('customers.restore', $customer))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status', 'این مشتری از قبل فعال است.');

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deleted_at' => null]);
    }

    public function test_phone_of_restored_customer_stays_locked(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['phone' => '09121112233']);
        $customer->delete();

        // پیش از بازگردانی: شماره هنوز قفل است.
        $this->actingAs($manager)->post(route('customers.store'), [
            'name' => 'تکرار شماره',
            'phone' => '09121112233',
            'type' => 'owner',
        ])->assertSessionHasErrors('phone');

        $this->actingAs($manager)->patch(route('customers.restore', $customer));

        // پس از بازگردانی هم همان شماره قفل می‌ماند.
        $this->actingAs($manager)->post(route('customers.store'), [
            'name' => 'تکرار شماره',
            'phone' => '09121112233',
            'type' => 'owner',
        ])->assertSessionHasErrors('phone');

        $this->assertSame(1, Customer::withTrashed()->where('phone', '09121112233')->count());
    }

    public function test_restore_requires_patch_method(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create();
        $customer->delete();

        $this->actingAs($manager)
            ->get(route('customers.restore', $customer))
            ->assertMethodNotAllowed();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    public function test_restore_route_rejects_a_merged_customer(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create([
            'assigned_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), [
                'other_customer_id' => $drop->id,
                'survivor' => 'current',
                'name_source' => 'current',
                'assigned_user_id' => 'keep',
                'confirm' => '1',
            ])
            ->assertRedirect(route('customers.show', $keep));

        $this->assertSoftDeleted('customers', ['id' => $drop->id]);

        $this->actingAs($manager)
            ->patch(route('customers.restore', $drop))
            ->assertRedirect(route('customers.index', ['archived' => 1]))
            ->assertSessionHas('status', 'این مشتری در مشتری دیگری ادغام شده و قابل بازگردانی نیست.');

        $this->assertSoftDeleted('customers', [
            'id' => $drop->id,
            'merged_into_id' => $keep->id,
        ]);
    }

    public function test_archived_row_hides_details_link_and_shows_restore_button(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'مشتری بی‌لینک']);
        $customer->delete();

        $response = $this->actingAs($manager)
            ->get(route('customers.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('بازگردانی');

        // نام رکورد آرشیوشده لینک صفحهٔ جزئیات نیست (آدرس restore پیشوند همان مسیر است،
        // پس وجود ویژگی href دقیق را می‌سنجیم، نه خود رشتهٔ مسیر را).
        $response->assertDontSee('href="'.route('customers.show', $customer).'"', false);
    }

    public function test_archived_chip_links_back_to_plain_list(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)
            ->get(route('customers.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('شامل آرشیوها');
    }
}
