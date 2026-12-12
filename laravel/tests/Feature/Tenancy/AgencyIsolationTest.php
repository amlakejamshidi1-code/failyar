<?php

namespace Tests\Feature\Tenancy;

use App\Models\Amenity;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\FollowUp;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * آزمون‌های جداسازی داده بین آژانس‌ها.
 *
 * هر تست ثابت می‌کند کاربر یک آژانس نمی‌تواند دادهٔ آژانس دیگر را
 * بخواند یا تغییر دهد. انتظار: 404 (عدم افشا) و دست‌نخورده ماندن رکورد.
 */
class AgencyIsolationTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    // ─── Property ──────────────────────────────────────────────

    public function test_cannot_view_other_agency_property(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $property = Property::factory()->for($foreign['agency'])->create();

        $this->actingAs($actor)
            ->get(route('properties.show', $property))
            ->assertNotFound();
    }

    public function test_cannot_update_other_agency_property(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $property = Property::factory()->for($foreign['agency'])->create(['title' => 'اصلی']);

        $this->actingAs($actor)
            ->put(route('properties.update', $property), ['title' => 'هک'])
            ->assertNotFound();

        $this->assertSame('اصلی', $property->refresh()->title);
    }

    public function test_cannot_archive_other_agency_property(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $property = Property::factory()->for($foreign['agency'])->create();

        $this->actingAs($actor)
            ->patch(route('properties.archive', $property))
            ->assertNotFound();

        $this->assertSame(Property::STATUS_ACTIVE, $property->refresh()->status);
    }

    public function test_cannot_restore_other_agency_property(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $property = Property::factory()->for($foreign['agency'])->create([
            'status' => Property::STATUS_ARCHIVED,
        ]);

        $this->actingAs($actor)
            ->patch(route('properties.restore', $property))
            ->assertNotFound();

        $this->assertSame(Property::STATUS_ARCHIVED, $property->refresh()->status);
    }

    // ─── Customer ──────────────────────────────────────────────

    public function test_cannot_view_other_agency_customer(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $customer = Customer::factory()->for($foreign['agency'])->create();

        $this->actingAs($actor)
            ->get(route('customers.show', $customer))
            ->assertNotFound();
    }

    public function test_cannot_update_other_agency_customer(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $customer = Customer::factory()->for($foreign['agency'])->create(['name' => 'اصلی']);

        $this->actingAs($actor)
            ->put(route('customers.update', $customer), ['name' => 'هک', 'phone' => $customer->phone, 'type' => $customer->type])
            ->assertNotFound();

        $this->assertSame('اصلی', $customer->refresh()->name);
    }

    public function test_cannot_delete_other_agency_customer(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $customer = Customer::factory()->for($foreign['agency'])->create();

        $this->actingAs($actor)
            ->delete(route('customers.destroy', $customer))
            ->assertNotFound();

        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'deleted_at' => null]);
    }

    // ─── Demand ────────────────────────────────────────────────

    public function test_cannot_view_other_agency_demand(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $demand = $this->createDemandForAgency($foreign['agency'], $foreign['user']);

        $this->actingAs($actor)
            ->get(route('demands.edit', $demand))
            ->assertNotFound();
    }

    public function test_cannot_update_other_agency_demand(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $demand = $this->createDemandForAgency($foreign['agency'], $foreign['user']);
        $original = $demand->budget_max;

        $this->actingAs($actor)
            ->put(route('demands.update', $demand), [
                'customer_id' => $demand->customer_id,
                'listing_section' => $demand->listing_section,
                'deal_type' => $demand->deal_type,
                'property_type' => $demand->property_type,
                'budget_max' => 999,
            ])
            ->assertNotFound();

        $this->assertSame($original, $demand->refresh()->budget_max);
    }

    public function test_cannot_destroy_other_agency_demand(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $demand = $this->createDemandForAgency($foreign['agency'], $foreign['user']);

        $this->actingAs($actor)
            ->delete(route('demands.destroy', $demand))
            ->assertNotFound();

        $this->assertDatabaseHas('demands', ['id' => $demand->id]);
    }

    public function test_cannot_connect_property_to_other_agency_demand(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $demand = $this->createDemandForAgency($foreign['agency'], $foreign['user']);
        $myProperty = Property::factory()->for($actor->agency)->create([
            'listing_section' => $demand->listing_section,
            'deal_type' => $demand->deal_type,
        ]);

        $this->actingAs($actor)
            ->post(route('demands.matching.connect', [$demand, $myProperty]))
            ->assertNotFound();

        $this->assertDatabaseCount('demand_property_match', 0);
    }

    public function test_cannot_disconnect_other_agency_demand_match(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $demand = $this->createDemandForAgency($foreign['agency'], $foreign['user']);
        $foreignProperty = Property::factory()->for($foreign['agency'])->create([
            'listing_section' => $demand->listing_section,
            'deal_type' => $demand->deal_type,
        ]);
        $demand->matches()->create([
            'property_id' => $foreignProperty->id,
            'agency_id' => $foreign['agency']->id,
            'connected_by_user_id' => $foreign['user']->id,
        ]);

        $this->actingAs($actor)
            ->delete(route('demands.matching.disconnect', [$demand, $foreignProperty]))
            ->assertNotFound();

        $this->assertDatabaseCount('demand_property_match', 1);
    }

    // ─── FollowUp ──────────────────────────────────────────────

    public function test_cannot_update_other_agency_followup(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $followUp = FollowUp::factory()->for($foreign['agency'])->create([
            'assigned_user_id' => $foreign['user']->id,
            'due_at' => now()->addDay(),
        ]);

        $originalDueAt = $followUp->due_at;

        $this->actingAs($actor)
            ->put(route('follow-ups.update', $followUp), [
                'type' => $followUp->type,
                'due_at' => now()->addDays(2)->format('Y-m-d H:i'),
            ])
            ->assertNotFound();

        $this->assertEquals($originalDueAt, $followUp->refresh()->due_at);
    }

    public function test_cannot_complete_other_agency_followup(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $followUp = FollowUp::factory()->for($foreign['agency'])->create([
            'assigned_user_id' => $foreign['user']->id,
            'due_at' => now()->addDay(),
        ]);

        $this->actingAs($actor)
            ->patch(route('follow-ups.complete', $followUp), ['result' => 'هک'])
            ->assertNotFound();

        $this->assertNull($followUp->refresh()->completed_at);
    }

    public function test_cannot_delete_other_agency_followup(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $followUp = FollowUp::factory()->for($foreign['agency'])->create([
            'assigned_user_id' => $foreign['user']->id,
            'due_at' => now()->addDay(),
        ]);

        $this->actingAs($actor)
            ->delete(route('follow-ups.destroy', $followUp))
            ->assertNotFound();

        $this->assertDatabaseHas('follow_ups', ['id' => $followUp->id]);
    }

    // ─── Settings: Tag ─────────────────────────────────────────

    public function test_cannot_toggle_other_agency_tag(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $tag = Tag::factory()->for($foreign['agency'])->create(['is_active' => true]);

        $this->actingAs($actor)
            ->patch(route('settings.tags.toggle', $tag))
            ->assertNotFound();

        $this->assertTrue($tag->refresh()->is_active);
    }

    public function test_cannot_reorder_other_agency_tag(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $tag = Tag::factory()->for($foreign['agency'])->create(['sort_order' => 0]);

        $this->actingAs($actor)
            ->post(route('settings.tags.reorder'), ['id' => $tag->id, 'direction' => 'down'])
            ->assertNotFound(); // global scope filters record before policy runs

        $this->assertSame(0, $tag->refresh()->sort_order);
    }

    // ─── Settings: Amenity ─────────────────────────────────────

    public function test_cannot_toggle_other_agency_amenity(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $amenity = Amenity::factory()->for($foreign['agency'])->create(['is_active' => true]);

        $this->actingAs($actor)
            ->patch(route('settings.amenities.toggle', $amenity))
            ->assertNotFound();

        $this->assertTrue($amenity->refresh()->is_active);
    }

    public function test_cannot_reorder_other_agency_amenity(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $amenity = Amenity::factory()->for($foreign['agency'])->create(['sort_order' => 0]);

        $this->actingAs($actor)
            ->post(route('settings.amenities.reorder'), ['id' => $amenity->id, 'direction' => 'down'])
            ->assertNotFound(); // global scope filters record before policy runs

        $this->assertSame(0, $amenity->refresh()->sort_order);
    }

    // ─── Settings: User ────────────────────────────────────────

    public function test_cannot_edit_other_agency_user(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();

        $this->actingAs($actor)
            ->get(route('settings.users.edit', $foreign['user']))
            ->assertNotFound();
    }

    public function test_cannot_toggle_other_agency_user(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();

        $this->actingAs($actor)
            ->patch(route('settings.users.toggle', $foreign['user']))
            ->assertNotFound();

        $this->assertTrue($foreign['user']->refresh()->isActive());
    }

    // ─── Image serving ─────────────────────────────────────────

    public function test_cannot_serve_other_agency_property_image(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $property = Property::factory()->for($foreign['agency'])->create();
        $image = PropertyImage::factory()->for($property)->for($foreign['agency'])->create();

        $this->actingAs($actor)
            ->get(route('properties.images.show', [$property, $image]))
            ->assertNotFound();
    }

    public function test_cannot_serve_other_agency_property_thumb(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $property = Property::factory()->for($foreign['agency'])->create();
        $image = PropertyImage::factory()->for($property)->for($foreign['agency'])->create();

        $this->actingAs($actor)
            ->get(route('properties.images.thumb', [$property, $image]))
            ->assertNotFound();
    }

    // ─── Pending image session isolation ───────────────────────

    public function test_pending_image_token_is_scoped_to_session(): void
    {
        $agency = $this->createAgency();
        $userA = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $userB = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        // کاربر A یک تصویر موقت واقعی آپلود می‌کند تا آزمون به نبود فایل تکیه نکند.
        $token = $this->actingAs($userA)->post(route('properties.images.pending.store'), [
            'image' => UploadedFile::fake()->image('photo.jpg', 320, 240),
        ])->json('token');

        $pending = $this->app['session']->get('property_image_pending');
        $this->assertIsString($token);
        $this->assertArrayHasKey($token, $pending);

        // نشست دیگر (کاربر دیگر همان آژانس) نه می‌بیند و نه حذف می‌کند.
        $this->flushSession();

        $this->actingAs($userB)
            ->get(route('properties.images.pending.show', $token))
            ->assertNotFound();

        $this->actingAs($userB)
            ->delete(route('properties.images.pending.destroy', $token))
            ->assertNotFound();

        // توکن هنوز در نشست صاحبش کار می‌کند.
        $this->actingAs($userA)
            ->withSession(['property_image_pending' => $pending])
            ->get(route('properties.images.pending.show', $token))
            ->assertOk();

        $this->actingAs($userA)
            ->withSession(['property_image_pending' => $pending])
            ->delete(route('properties.images.pending.destroy', $token))
            ->assertOk();
    }

    // ─── Count / list leak checks ──────────────────────────────

    public function test_dashboard_counts_only_own_agency_data(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();

        // Create data for foreign agency
        Property::factory()->count(3)->for($foreign['agency'])->create();
        Demand::factory()->for($foreign['agency'])->create([
            'assigned_user_id' => $foreign['user']->id,
            'customer_id' => Customer::factory()->for($foreign['agency']),
        ]);

        // Create data for actor's agency
        Property::factory()->for($actor->agency)->create();

        $response = $this->actingAs($actor)->get(route('dashboard'));
        $response->assertOk();

        // Actor should only see their own agency's counts
        $viewData = $response->viewData('activePropertyCount');
        $this->assertSame(1, $viewData);
    }

    public function test_matching_overview_only_shows_own_agency_demands(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        $this->createDemandForAgency($foreign['agency'], $foreign['user']);

        $response = $this->actingAs($actor)->get(route('matching.index'));
        $response->assertOk();

        $demands = $response->viewData('demands');
        $this->assertCount(0, $demands);
    }

    public function test_calendar_only_shows_own_agency_followups(): void
    {
        [$actor, $foreign] = $this->setupTwoAgencies();
        FollowUp::factory()->for($foreign['agency'])->create([
            'assigned_user_id' => $foreign['user']->id,
            'due_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($actor)->get(route('calendar.index'));
        $response->assertOk();

        $overdue = $response->viewData('overdue');
        $today = $response->viewData('today');
        $this->assertCount(0, $overdue);
        $this->assertCount(0, $today);
    }

    // ─── Helpers ───────────────────────────────────────────────

    /**
     * @return array{0: User, 1: array{agency: \App\Models\Agency, user: User}}
     */
    private function setupTwoAgencies(): array
    {
        $agency = $this->createAgency();
        $actor = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $foreign = $this->createOtherAgencyWithUser();

        return [$actor, $foreign];
    }

    private function createDemandForAgency($agency, User $user): Demand
    {
        $customer = Customer::factory()->for($agency)->create();

        return Demand::factory()->for($agency)->create([
            'customer_id' => $customer->id,
            'assigned_user_id' => $user->id,
            'listing_section' => 'residential',
            'deal_type' => 'sale',
            'property_type' => 'apartment',
        ]);
    }
}
