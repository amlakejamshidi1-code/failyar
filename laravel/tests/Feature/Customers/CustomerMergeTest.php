<?php

namespace Tests\Feature\Customers;

use App\Models\Amenity;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\DemandPropertyMatch;
use App\Models\FollowUp;
use App\Models\Property;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * ادغام کامل دو مشتری (TASK-018، تصمیم ۵۵).
 */
class CustomerMergeTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Customer $other, array $overrides = []): array
    {
        return array_merge([
            'other_customer_id' => $other->id,
            'survivor' => 'current',
            'name_source' => 'current',
            'assigned_user_id' => 'keep',
            'confirm' => '1',
        ], $overrides);
    }

    public function test_merge_page_renders_for_the_record_owner(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'مشتری اصلی']);
        Customer::factory()->forAgency($agency->id)->buyer()->create(['name' => 'مشتری دوم']);

        $this->actingAs($manager)
            ->get(route('customers.merge.create', $customer))
            ->assertOk()
            ->assertSee('ادغام مشتری')
            ->assertSee('مشتری اصلی')
            ->assertSee('مشتری دوم');
    }

    public function test_merge_page_renders_the_shared_confirm_dialog(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'مشتری اصلی']);
        Customer::factory()->forAgency($agency->id)->buyer()->create(['name' => 'مشتری دوم']);

        $this->actingAs($manager)
            ->get(route('customers.merge.create', $customer))
            ->assertOk()
            ->assertSee('data-confirm-dialog', false)
            ->assertSee('data-confirm="این ادغام انجام شود؟', false)
            ->assertSee('data-confirm-accept', false);
    }

    public function test_merge_page_excludes_archived_other_agency_and_itself(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'خودم']);
        Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'کاندید فعال']);

        $archived = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'بایگانی‌شده']);
        $archived->delete();

        $other = $this->createOtherAgencyWithUser();
        Customer::factory()->forAgency($other['agency']->id)->owner()->create(['name' => 'آژانس دیگر']);

        $this->actingAs($manager)
            ->get(route('customers.merge.create', $customer))
            ->assertOk()
            ->assertSee('کاندید فعال')
            ->assertDontSee('بایگانی‌شده')
            ->assertDontSee('آژانس دیگر');
    }

    public function test_manager_moves_all_relations_to_the_surviving_customer(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'ماندگار',
            'phone' => '09120000001',
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->buyer()->create([
            'name' => 'بازنده',
            'phone' => '09120000002',
            'assigned_user_id' => $manager->id,
        ]);

        $property = Property::factory()->forAgency($agency->id)->create(['owner_customer_id' => $drop->id]);
        $archivedProperty = Property::factory()->forAgency($agency->id)->archived()->create(['owner_customer_id' => $drop->id]);
        $demand = Demand::factory()->forAgency($agency->id)->create([
            'customer_id' => $drop->id,
            'assigned_user_id' => $manager->id,
        ]);
        $archivedDemand = Demand::factory()->forAgency($agency->id)->create([
            'customer_id' => $drop->id,
            'assigned_user_id' => $manager->id,
        ]);
        $archivedDemand->delete();

        $match = DemandPropertyMatch::create([
            'agency_id' => $agency->id,
            'demand_id' => $demand->id,
            'property_id' => $property->id,
            'connected_by_user_id' => $manager->id,
        ]);

        $followUp = FollowUp::factory()->forAgency($agency->id)->create([
            'customer_id' => $drop->id,
            'demand_id' => $demand->id,
            'property_id' => $property->id,
            'assigned_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($drop))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('status');

        $this->assertSame($keep->id, $property->fresh()->owner_customer_id);
        $this->assertSame($keep->id, $archivedProperty->fresh()->owner_customer_id);
        $this->assertSame($keep->id, $demand->fresh()->customer_id);
        $this->assertSame($keep->id, Demand::withTrashed()->find($archivedDemand->id)->customer_id);
        $this->assertSame($keep->id, $followUp->fresh()->customer_id);

        // تطبیق‌ها و اتصال پیگیری دست نمی‌خورند.
        $this->assertDatabaseHas('demand_property_match', ['id' => $match->id, 'demand_id' => $demand->id]);
        $followUp->refresh();
        $this->assertSame($demand->id, $followUp->demand_id);
        $this->assertSame($property->id, $followUp->property_id);

        // رکورد بازنده آرشیو و نشانه‌گذاری می‌شود.
        $drop->refresh();
        $this->assertNotNull($drop->deleted_at);
        $this->assertSame($keep->id, $drop->merged_into_id);
        $this->assertNull($keep->fresh()->deleted_at);
    }

    public function test_type_is_summed_and_notes_are_appended(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'notes' => 'یادداشت اول',
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->buyer()->create([
            'notes' => 'یادداشت دوم',
            'assigned_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)->post(route('customers.merge.store', $keep), $this->payload($drop));

        $keep->refresh();
        $this->assertSame(Customer::TYPE_BOTH, $keep->type);
        $this->assertStringContainsString('یادداشت اول', $keep->notes);
        $this->assertStringContainsString('یادداشت دوم', $keep->notes);
        $this->assertStringContainsString("\n\n", $keep->notes);
    }

    public function test_same_type_is_not_changed_to_both(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $this->actingAs($manager)->post(route('customers.merge.store', $keep), $this->payload($drop));

        $this->assertSame(Customer::TYPE_OWNER, $keep->fresh()->type);
    }

    public function test_name_can_be_taken_from_the_other_record(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'نام قدیمی',
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'نام درست',
            'assigned_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($drop, ['name_source' => 'other']));

        $this->assertSame('نام درست', $keep->fresh()->name);
        $this->assertSame('نام درست', Customer::withTrashed()->find($drop->id)->name);
    }

    public function test_other_record_can_be_the_survivor(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $current = Customer::factory()->forAgency($agency->id)->owner()->create([
            'phone' => '09120000011',
            'assigned_user_id' => $manager->id,
        ]);
        $other = Customer::factory()->forAgency($agency->id)->buyer()->create([
            'phone' => '09120000012',
            'assigned_user_id' => $manager->id,
        ]);
        $demand = Demand::factory()->forAgency($agency->id)->create([
            'customer_id' => $current->id,
            'assigned_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)->post(
            route('customers.merge.store', $current),
            $this->payload($other, ['survivor' => 'other', 'name_source' => 'other']),
        )->assertRedirect(route('customers.index'));

        $this->assertSame($other->id, $demand->fresh()->customer_id);
        $this->assertSame('09120000012', $other->fresh()->phone);

        $current->refresh();
        $this->assertNotNull($current->deleted_at);
        $this->assertSame($other->id, $current->merged_into_id);
    }

    public function test_manager_can_set_or_clear_the_assigned_user(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $this->actingAs($manager)->post(
            route('customers.merge.store', $keep),
            $this->payload($drop, ['assigned_user_id' => (string) $agent->id]),
        );

        $this->assertSame($agent->id, $keep->fresh()->assigned_user_id);

        $anotherDrop = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $this->actingAs($manager)->post(
            route('customers.merge.store', $keep),
            $this->payload($anotherDrop, ['assigned_user_id' => 'none']),
        );

        $this->assertNull($keep->fresh()->assigned_user_id);
    }

    public function test_merge_with_archived_customer_is_rejected(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);
        $archived = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);
        $archived->delete();

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($archived))
            ->assertNotFound();

        $this->assertSoftDeleted('customers', ['id' => $archived->id]);
        $this->assertNull($keep->fresh()->deleted_at);
        $this->assertNull($keep->fresh()->merged_into_id);
    }

    public function test_merge_with_another_agency_customer_returns_404(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $other = $this->createOtherAgencyWithUser();
        $foreign = Customer::factory()->forAgency($other['agency']->id)->owner()->create();

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($foreign))
            ->assertNotFound();

        $this->assertNull($keep->fresh()->deleted_at);
        $this->assertNull($keep->fresh()->merged_into_id);
        $this->assertNull($foreign->fresh()->deleted_at);
    }

    public function test_merge_with_itself_is_rejected(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $customer), $this->payload($customer))
            ->assertSessionHasErrors('other_customer_id');

        $this->assertNull($customer->fresh()->deleted_at);
        $this->assertNull($customer->fresh()->merged_into_id);
    }

    public function test_agent_with_agency_scope_but_no_ownership_gets_403(): void
    {
        $agency = $this->createAgency();
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $viewer = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_AGENCY]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $owner->id]);
        $other = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $owner->id]);

        $this->actingAs($viewer)
            ->post(route('customers.merge.store', $keep), $this->payload($other))
            ->assertForbidden();

        $this->assertNull($keep->fresh()->deleted_at);
        $this->assertNull($other->fresh()->deleted_at);
    }

    public function test_agent_without_visibility_gets_404(): void
    {
        $agency = $this->createAgency();
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $other = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $owner->id]);
        $otherCustomer = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $owner->id]);

        $this->actingAs($other)
            ->post(route('customers.merge.store', $keep), $this->payload($otherCustomer))
            ->assertNotFound();

        $this->assertNull($keep->fresh()->deleted_at);
    }

    public function test_success_message_names_both_records_before_the_merge(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'نام ماندگار',
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'نام بازنده',
            'assigned_user_id' => $manager->id,
        ]);

        Property::factory()->forAgency($agency->id)->create(['owner_customer_id' => $drop->id]);
        Demand::factory()->forAgency($agency->id)->create(['customer_id' => $drop->id]);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($drop, ['name_source' => 'other']))
            ->assertSessionHas('status', 'مشتری «نام بازنده» در «نام ماندگار» ادغام شد؛ ۱ ملک، ۱ تقاضا و ۰ پیگیری منتقل شد.');
    }

    public function test_second_submission_after_merge_does_not_move_relations_twice(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'ماندگار قفل',
            'notes' => 'یادداشت ماندگار',
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->buyer()->create([
            'name' => 'بازنده قفل',
            'notes' => 'یادداشت بازنده',
            'assigned_user_id' => $manager->id,
        ]);

        $property = Property::factory()->forAgency($agency->id)->create(['owner_customer_id' => $drop->id]);
        $demand = Demand::factory()->forAgency($agency->id)->create(['customer_id' => $drop->id]);
        $followUp = FollowUp::factory()->forAgency($agency->id)->create(['customer_id' => $drop->id]);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($drop))
            ->assertRedirect(route('customers.index'));

        // ارسال تکراری همان فرم نباید دوباره انتقال یا دوبارهٔ شمارش انجام دهد.
        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($drop))
            ->assertNotFound();

        $this->assertSame($keep->id, $property->fresh()->owner_customer_id);
        $this->assertSame($keep->id, $demand->fresh()->customer_id);
        $this->assertSame($keep->id, $followUp->fresh()->customer_id);
        // یادداشت‌ها یک‌بار و فقط یک‌بار پیوند خورده‌اند.
        $this->assertSame("یادداشت ماندگار\n\nیادداشت بازنده", $keep->fresh()->notes);
    }

    public function test_agent_owner_of_both_records_can_merge(): void
    {
        $agency = $this->createAgency();
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $agent->id]);
        $drop = Customer::factory()->forAgency($agency->id)->buyer()->create(['assigned_user_id' => $agent->id]);

        $this->actingAs($agent)
            ->post(route('customers.merge.store', $keep), $this->payload($drop))
            ->assertRedirect(route('customers.index'));

        $this->assertNotNull($drop->fresh()->deleted_at);
        $this->assertSame($keep->id, $drop->fresh()->merged_into_id);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $agency = $this->createAgency();
        $keep = Customer::factory()->forAgency($agency->id)->owner()->create();
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create();

        $this->post(route('customers.merge.store', $keep), $this->payload($drop))
            ->assertRedirect(route('login'));

        $this->assertNull($drop->fresh()->deleted_at);
    }

    public function test_confirmation_checkbox_is_required(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $payload = $this->payload($drop);
        unset($payload['confirm']);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $payload)
            ->assertSessionHasErrors('confirm');

        $this->assertNull($drop->fresh()->deleted_at);
    }

    public function test_merged_customer_cannot_be_restored(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $this->actingAs($manager)->post(route('customers.merge.store', $keep), $this->payload($drop));

        $this->actingAs($manager)
            ->patch(route('customers.restore', $drop))
            ->assertRedirect(route('customers.index', ['archived' => 1]))
            ->assertSessionHas('status', 'این مشتری در مشتری دیگری ادغام شده و قابل بازگردانی نیست.');

        $this->assertSoftDeleted('customers', ['id' => $drop->id]);
        $this->assertSame($keep->id, $drop->fresh()->merged_into_id);
    }

    public function test_merged_record_shows_label_and_no_restore_button(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'ماندگار نهایی',
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create([
            'name' => 'ادغام‌شدهٔ آزمایشی',
            'assigned_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)->post(route('customers.merge.store', $keep), $this->payload($drop));

        $response = $this->actingAs($manager)
            ->get(route('customers.index', ['archived' => 1]))
            ->assertOk()
            ->assertSee('ادغام‌شده در ماندگار نهایی');

        $response->assertDontSee('action="'.route('customers.restore', $drop).'"', false);
    }

    public function test_phone_of_the_dropped_record_stays_locked(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create([
            'phone' => '09120000021',
            'assigned_user_id' => $manager->id,
        ]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create([
            'phone' => '09120000022',
            'assigned_user_id' => $manager->id,
        ]);

        $this->actingAs($manager)->post(route('customers.merge.store', $keep), $this->payload($drop));

        $this->actingAs($manager)->post(route('customers.store'), [
            'name' => 'ثبت دوبارهٔ شمارهٔ بازنده',
            'phone' => '09120000022',
            'type' => 'owner',
        ])->assertSessionHasErrors('phone');

        $this->assertSame(1, Customer::withTrashed()->where('phone', '09120000022')->count());
    }

    public function test_merge_page_of_another_agency_customer_returns_404(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $other = $this->createOtherAgencyWithUser();
        $foreign = Customer::factory()->forAgency($other['agency']->id)->owner()->create();

        $this->actingAs($manager)
            ->get(route('customers.merge.create', $foreign))
            ->assertNotFound();
    }

    public function test_agent_without_ownership_cannot_open_the_merge_page(): void
    {
        $agency = $this->createAgency();
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_OWN]);
        $viewer = $this->createUser($agency, ['role' => User::ROLE_AGENT, 'access_scope' => User::ACCESS_AGENCY]);

        $customer = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $owner->id]);

        $this->actingAs($viewer)
            ->get(route('customers.merge.create', $customer))
            ->assertForbidden();
    }

    public function test_merge_unions_amenities_and_tags_without_detaching_the_survivor(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);
        $drop = Customer::factory()->forAgency($agency->id)->owner()->create(['assigned_user_id' => $manager->id]);

        $shared = Amenity::factory()->for($agency)->create();
        $keepOnly = Amenity::factory()->for($agency)->create();
        $dropOnly = Amenity::factory()->for($agency)->create();

        $keep->amenities()->sync([$shared->id, $keepOnly->id]);
        $drop->amenities()->sync([$shared->id, $dropOnly->id]);

        $keepTag = Tag::factory()->for($agency)->create();
        $dropTag = Tag::factory()->for($agency)->create();
        $keep->tags()->sync([$keepTag->id]);
        $drop->tags()->sync([$dropTag->id]);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($drop))
            ->assertRedirect(route('customers.index'));

        $amenities = $keep->fresh()->amenities()->pluck('amenities.id')->sort()->values()->all();
        $tags = $keep->fresh()->tags()->pluck('tags.id')->sort()->values()->all();

        $this->assertSame(
            collect([$shared->id, $keepOnly->id, $dropOnly->id])->sort()->values()->all(),
            $amenities,
        );
        $this->assertSame(
            collect([$keepTag->id, $dropTag->id])->sort()->values()->all(),
            $tags,
        );
    }

    public function test_merge_redirects_with_survivor_view_link(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $keep = Customer::factory()->forAgency($agency->id)->owner()->create(['name' => 'ماندگار']);
        $drop = Customer::factory()->forAgency($agency->id)->buyer()->create(['name' => 'بازنده']);

        $this->actingAs($manager)
            ->post(route('customers.merge.store', $keep), $this->payload($drop))
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('view_merge_survivor', $keep->id);

        $this->actingAs($manager)
            ->get(route('customers.index'))
            ->assertOk()
            ->assertSee('مشاهدهٔ مشتری')
            ->assertSee('href="'.route('customers.show', $keep).'"', false);
    }
}
