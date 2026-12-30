<?php

namespace Tests\Feature\Settings;

use App\Models\Agency;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPropertyData;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * نهایی‌سازی سطح دسترسی مدیر آژانس و مشاور — تصمیم ۶۲.
 *
 * - مدیر آژانس همیشه آژانس‌گستر است و نمی‌تواند دامنهٔ دسترسی خودش را ترک کند.
 * - مشاور با access_scope=agency رکوردهای همکاران را می‌بیند ولی ویرایش نمی‌کند.
 * - رکورد آژانس دیگر برای همه ۴۰۴ است، نه ۴۰۳.
 */
class UserAccessScopeTest extends TestCase
{
    use BuildsPropertyData, CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private Agency $otherAgency;

    private User $manager;

    private User $viewer;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = $this->createAgency();
        $this->otherAgency = $this->createAgency();

        $this->manager = $this->createUser($this->agency, [
            'role' => User::ROLE_MANAGER,
            'access_scope' => User::ACCESS_AGENCY,
            'name' => 'مدیر اصلی',
        ]);
        $this->viewer = $this->createUser($this->agency, [
            'role' => User::ROLE_AGENT,
            'access_scope' => User::ACCESS_AGENCY,
            'name' => 'مشاور فراگیر',
        ]);
        $this->owner = $this->createUser($this->agency, [
            'role' => User::ROLE_AGENT,
            'access_scope' => User::ACCESS_OWN,
            'name' => 'مشاور مالک',
        ]);
    }

    public function test_manager_cannot_downgrade_own_access_scope_via_validation_error(): void
    {
        $response = $this->actingAs($this->manager)->putJson(route('settings.users.update', $this->manager), [
            'name' => $this->manager->name,
            'phone' => $this->manager->phone,
            'password' => '',
            'role' => User::ROLE_MANAGER,
            'access_scope' => User::ACCESS_OWN,
            'status' => User::STATUS_ACTIVE,
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['access_scope']);

        $this->assertStringContainsString(
            'دامنهٔ دسترسی خودتان را نمی‌توانید تغییر دهید.',
            (string) $response->json('errors.access_scope.0')
        );
        $this->assertSame(User::ACCESS_AGENCY, $this->manager->refresh()->access_scope);
    }

    public function test_manager_cannot_downgrade_own_access_scope_via_form_submission(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.users.update', $this->manager), [
                'name' => $this->manager->name,
                'phone' => $this->manager->phone,
                'password' => '',
                'role' => User::ROLE_MANAGER,
                'access_scope' => User::ACCESS_OWN,
                'status' => User::STATUS_ACTIVE,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('access_scope');

        $this->assertSame(User::ACCESS_AGENCY, $this->manager->refresh()->access_scope);
        $this->assertSame(User::ROLE_MANAGER, $this->manager->role);
        $this->assertSame(User::STATUS_ACTIVE, $this->manager->status);
    }

    public function test_manager_can_update_own_profile_when_access_scope_stays_agency(): void
    {
        $this->actingAs($this->manager)
            ->put(route('settings.users.update', $this->manager), [
                'name' => 'مدیر اصلی ویرایش‌شده',
                'phone' => $this->manager->phone,
                'password' => '',
                'role' => User::ROLE_MANAGER,
                'access_scope' => User::ACCESS_AGENCY,
                'status' => User::STATUS_ACTIVE,
            ])
            ->assertRedirect(route('settings.users.index'));

        $this->assertSame('مدیر اصلی ویرایش‌شده', $this->manager->refresh()->name);
        $this->assertSame(User::ACCESS_AGENCY, $this->manager->access_scope);
    }

    public function test_self_edit_form_locks_access_scope(): void
    {
        $this->actingAs($this->manager)
            ->get(route('settings.users.edit', $this->manager))
            ->assertOk()
            ->assertSee('دامنهٔ دسترسی خودتان را نمی‌توانید تغییر دهید.')
            ->assertSee('<select', false)
            ->assertSee('name="access_scope"', false)
            ->assertSee('disabled', false);
    }

    public function test_users_list_uses_distinct_persian_scope_badges(): void
    {
        $this->actingAs($this->manager)
            ->get(route('settings.users.index'))
            ->assertOk()
            ->assertSee('مدیر آژانس')
            ->assertSee('دسترسی سراسری آژانس')
            ->assertSee('فراگیر آژانس')
            ->assertSee('فقط رکوردهای خود');
    }

    public function test_manager_always_gets_agency_scope_badge_even_if_column_is_stale(): void
    {
        $this->manager->forceFill(['access_scope' => User::ACCESS_OWN])->save();

        $this->actingAs($this->manager)
            ->get(route('settings.users.index'))
            ->assertOk()
            ->assertSee('دسترسی سراسری آژانس');
    }

    public function test_agent_with_agency_scope_can_view_but_not_update_colleagues_property(): void
    {
        $colleague = Property::factory()->for($this->agency)->create([
            'title' => 'ملک همکار',
            'assigned_user_id' => $this->owner->id,
        ]);
        $own = Property::factory()->for($this->agency)->create([
            'title' => 'ملک خودم',
            'assigned_user_id' => $this->viewer->id,
        ]);

        $this->actingAs($this->viewer)->get(route('properties.show', $colleague))->assertOk();
        $this->actingAs($this->viewer)
            ->put(route('properties.update', $colleague), $this->propertyPayload(['title' => 'دستکاری']))
            ->assertForbidden();
        $this->actingAs($this->viewer)->patch(route('properties.archive', $colleague))->assertForbidden();

        $this->actingAs($this->viewer)->get(route('properties.show', $own))->assertOk();
        $this->actingAs($this->viewer)
            ->put(route('properties.update', $own), $this->propertyPayload(['title' => 'ملک خودم ویرایش‌شده']))
            ->assertRedirect(route('properties.show', $own));

        $this->assertSame('ملک همکار', $colleague->refresh()->title);
        $this->assertSame(Property::STATUS_ACTIVE, $colleague->status);
    }

    public function test_agent_with_agency_scope_can_view_but_not_update_colleagues_customer(): void
    {
        $colleague = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'name' => 'مشتری همکار',
            'phone' => '09121112001',
            'assigned_user_id' => $this->owner->id,
        ]);
        $own = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'name' => 'مشتری خودم',
            'phone' => '09121112002',
            'assigned_user_id' => $this->viewer->id,
        ]);

        $this->actingAs($this->viewer)->get(route('customers.show', $colleague))->assertOk();
        $this->actingAs($this->viewer)->put(route('customers.update', $colleague), [
            'name' => 'دستکاری',
            'phone' => '09121112001',
            'type' => 'owner',
        ])->assertForbidden();
        $this->actingAs($this->viewer)->delete(route('customers.destroy', $colleague))->assertForbidden();

        $this->actingAs($this->viewer)->get(route('customers.show', $own))->assertOk();
        $this->actingAs($this->viewer)->put(route('customers.update', $own), [
            'name' => 'مشتری خودم ویرایش‌شده',
            'phone' => '09121112002',
            'type' => 'owner',
        ])->assertRedirect(route('customers.show', $own));

        $this->assertSame('مشتری همکار', $colleague->refresh()->name);
        $this->assertNull($colleague->deleted_at);
    }

    public function test_agent_with_agency_scope_can_view_but_not_update_colleagues_demand(): void
    {
        $colleagueCustomer = Customer::factory()->forAgency($this->agency->id)->buyer()->create([
            'phone' => '09121112003',
            'assigned_user_id' => $this->owner->id,
        ]);
        $ownCustomer = Customer::factory()->forAgency($this->agency->id)->buyer()->create([
            'phone' => '09121112004',
            'assigned_user_id' => $this->viewer->id,
        ]);

        $colleague = Demand::factory()->forAgency($this->agency->id)->create([
            'customer_id' => $colleagueCustomer->id,
            'assigned_user_id' => $this->owner->id,
            'notes' => 'تقاضای همکار',
        ]);
        $own = Demand::factory()->forAgency($this->agency->id)->create([
            'customer_id' => $ownCustomer->id,
            'assigned_user_id' => $this->viewer->id,
        ]);

        $this->actingAs($this->viewer)->get(route('demands.matching', $colleague))->assertOk();
        $this->actingAs($this->viewer)->get(route('demands.edit', $colleague))->assertForbidden();
        $this->actingAs($this->viewer)
            ->put(route('demands.update', $colleague), $this->demandPayload($colleagueCustomer->id, ['notes' => 'دستکاری']))
            ->assertForbidden();
        $this->actingAs($this->viewer)->patch(route('demands.close', $colleague))->assertForbidden();
        $this->actingAs($this->viewer)->delete(route('demands.destroy', $colleague))->assertForbidden();

        $this->actingAs($this->viewer)->get(route('demands.matching', $own))->assertOk();
        $this->actingAs($this->viewer)
            ->put(route('demands.update', $own), $this->demandPayload($ownCustomer->id, ['notes' => 'یادداشت تازه']))
            ->assertRedirect(route('demands.index'));

        $colleague->refresh();
        $this->assertSame('تقاضای همکار', $colleague->notes);
        $this->assertSame(Demand::STATUS_ACTIVE, $colleague->status);
        $this->assertNull($colleague->deleted_at);
    }

    public function test_cross_agency_records_return_not_found_for_manager_and_agency_scope_agent(): void
    {
        $foreignCustomer = Customer::factory()->forAgency($this->otherAgency->id)->owner()->create([
            'phone' => '09121112005',
        ]);
        $foreignDemand = Demand::factory()->forAgency($this->otherAgency->id)->create([
            'customer_id' => $foreignCustomer->id,
        ]);
        $foreignProperty = Property::factory()->forAgency($this->otherAgency->id)->create();

        foreach ([$this->manager, $this->viewer] as $actor) {
            $this->actingAs($actor)
                ->get(route('properties.show', $foreignProperty))
                ->assertNotFound();
            $this->actingAs($actor)
                ->put(route('properties.update', $foreignProperty), $this->propertyPayload())
                ->assertNotFound();

            $this->actingAs($actor)
                ->get(route('customers.show', $foreignCustomer))
                ->assertNotFound();
            $this->actingAs($actor)
                ->put(route('customers.update', $foreignCustomer), [
                    'name' => 'نفوذ',
                    'phone' => '09121112005',
                    'type' => 'owner',
                ])
                ->assertNotFound();

            $this->actingAs($actor)
                ->get(route('demands.matching', $foreignDemand))
                ->assertNotFound();
            $this->actingAs($actor)
                ->put(route('demands.update', $foreignDemand), $this->demandPayload($foreignCustomer->id))
                ->assertNotFound();
        }

        $this->assertNotSame('نفوذ', $foreignCustomer->refresh()->name);
    }

    public function test_manager_can_view_and_update_any_agency_record(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->owner()->create([
            'name' => 'مشتری همکار',
            'phone' => '09121112006',
            'assigned_user_id' => $this->owner->id,
        ]);
        $property = Property::factory()->for($this->agency)->create([
            'title' => 'ملک همکار',
            'assigned_user_id' => $this->owner->id,
        ]);
        $demand = Demand::factory()->forAgency($this->agency->id)->create([
            'customer_id' => $customer->id,
            'assigned_user_id' => $this->owner->id,
        ]);

        $this->actingAs($this->manager)->get(route('properties.show', $property))->assertOk();
        $this->actingAs($this->manager)
            ->put(route('properties.update', $property), $this->propertyPayload(['title' => 'ملک ویرایش مدیر']))
            ->assertRedirect(route('properties.show', $property));

        $this->actingAs($this->manager)->get(route('customers.show', $customer))->assertOk();
        $this->actingAs($this->manager)
            ->put(route('customers.update', $customer), [
                'name' => 'مشتری ویرایش مدیر',
                'phone' => '09121112006',
                'type' => 'owner',
            ])
            ->assertRedirect(route('customers.show', $customer));

        $this->actingAs($this->manager)->get(route('demands.matching', $demand))->assertOk();
        $this->actingAs($this->manager)->get(route('demands.edit', $demand))->assertOk();
        $this->actingAs($this->manager)
            ->put(route('demands.update', $demand), $this->demandPayload($customer->id, ['notes' => 'یادداشت مدیر']))
            ->assertRedirect(route('demands.index'));

        $this->assertSame('ملک ویرایش مدیر', $property->refresh()->title);
        $this->assertSame('مشتری ویرایش مدیر', $customer->refresh()->name);
        $this->assertSame('یادداشت مدیر', $demand->refresh()->notes);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function demandPayload(int $customerId, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customerId,
            'listing_section' => 'residential',
            'deal_type' => 'sale',
            'property_type' => 'apartment',
            'min_price' => '3,000,000,000',
            'max_price' => '6,000,000,000',
            'min_area_sqm' => '80',
            'max_area_sqm' => '150',
            'area_name' => 'محدودهٔ آزمون',
            'notes' => 'تقاضای آزمون',
        ], $overrides);
    }
}
