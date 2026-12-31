<?php

namespace Tests\Feature\Properties;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPropertyData;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PropertyCrudTest extends TestCase
{
    use BuildsPropertyData, CreatesAccounts, RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/properties')->assertRedirect('/login');
        $this->post('/properties', $this->propertyPayload())->assertRedirect('/login');
    }

    public function test_manager_can_create_a_property_with_a_generated_code(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $response = $this->actingAs($manager)->post('/properties', $this->propertyPayload());

        $property = Property::query()->firstOrFail();

        $response->assertRedirect(route('properties.show', $property));

        $this->assertSame('P-1001', $property->code);
        $this->assertSame($agency->id, $property->agency_id);
        $this->assertSame(18_500_000_000, $property->sale_price);
        $this->assertSame('09123456789', $property->owner_phone);
        $this->assertSame($manager->id, $property->assigned_user_id);
        $this->assertSame(Property::STATUS_ACTIVE, $property->status);
        $this->assertSame('140.00', $property->area_sqm);
    }

    public function test_codes_are_sequential_and_never_reused_after_archive(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload(['title' => 'اول']));
        $this->actingAs($manager)->post('/properties', $this->propertyPayload(['title' => 'دوم']));

        $first = Property::query()->where('title', 'اول')->firstOrFail();
        $second = Property::query()->where('title', 'دوم')->firstOrFail();

        $this->assertSame('P-1001', $first->code);
        $this->assertSame('P-1002', $second->code);

        $this->actingAs($manager)->patch(route('properties.archive', $first))->assertRedirect();
        $this->actingAs($manager)->post('/properties', $this->propertyPayload(['title' => 'سوم']));

        $third = Property::query()->where('title', 'سوم')->firstOrFail();
        $this->assertSame('P-1003', $third->code);
    }

    public function test_code_and_agency_cannot_be_injected_from_the_form(): void
    {
        $agency = $this->createAgency();
        $otherAgency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload([
            'code' => 'P-9999',
            'agency_id' => $otherAgency->id,
            'status' => Property::STATUS_ARCHIVED,
        ]))->assertRedirect();

        $property = Property::query()->firstOrFail();

        $this->assertSame('P-1001', $property->code);
        $this->assertSame($agency->id, $property->agency_id);
        $this->assertSame(Property::STATUS_ACTIVE, $property->status);
    }

    public function test_manager_can_view_and_update_a_property(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = Property::factory()->for($agency)->create(['title' => 'عنوان پیشین']);

        $this->actingAs($manager)
            ->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('عنوان پیشین')
            ->assertSee($property->code)
            ->assertSee('مالک آزمون');

        $this->actingAs($manager)
            ->get(route('properties.edit', $property))
            ->assertOk()
            ->assertSee('عنوان پیشین');

        $this->actingAs($manager)
            ->put(route('properties.update', $property), $this->propertyPayload([
                'title' => 'عنوان تازه',
                'area_sqm' => '۱۵۰',
            ]))
            ->assertRedirect(route('properties.show', $property));

        $property->refresh();

        $this->assertSame('عنوان تازه', $property->title);
        $this->assertSame('150.00', $property->area_sqm);
        $this->assertStringStartsWith('P-', $property->code);
    }

    public function test_agent_only_sees_and_opens_own_properties(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT]);
        $otherAgent = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $own = Property::factory()->for($agency)->create([
            'title' => 'فایل خودم',
            'assigned_user_id' => $owner->id,
        ]);
        $others = Property::factory()->for($agency)->create([
            'title' => 'فایل همکار',
            'assigned_user_id' => $otherAgent->id,
        ]);

        $this->actingAs($owner)
            ->get('/properties')
            ->assertOk()
            ->assertSee('فایل خودم')
            ->assertDontSee('فایل همکار');

        $this->actingAs($owner)->get(route('properties.show', $own))->assertOk();
        $this->actingAs($owner)->get(route('properties.show', $others))->assertForbidden();
        $this->actingAs($owner)->get(route('properties.edit', $others))->assertForbidden();

        $this->actingAs($owner)
            ->put(route('properties.update', $others), $this->propertyPayload())
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('properties.archive', $others))
            ->assertForbidden();

        $this->actingAs($manager)->get(route('properties.show', $others))->assertOk();
    }

    public function test_agent_with_agency_scope_can_see_all_agency_properties(): void
    {
        $agency = $this->createAgency();
        $agent = $this->createUser($agency, [
            'role' => User::ROLE_AGENT,
            'access_scope' => User::ACCESS_AGENCY,
        ]);

        $property = Property::factory()->for($agency)->create(['title' => 'فایل همکار دیگر']);

        $this->actingAs($agent)->get('/properties')->assertOk()->assertSee('فایل همکار دیگر');
        $this->actingAs($agent)->get(route('properties.show', $property))->assertOk();
    }

    public function test_properties_of_another_agency_return_not_found(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);
        $foreignProperty = Property::factory()->for($this->createAgency())->create();

        $this->actingAs($manager)->get(route('properties.show', $foreignProperty))->assertNotFound();
        $this->actingAs($manager)->get(route('properties.edit', $foreignProperty))->assertNotFound();
        $this->actingAs($manager)
            ->put(route('properties.update', $foreignProperty), $this->propertyPayload())
            ->assertNotFound();
        $this->actingAs($manager)
            ->patch(route('properties.archive', $foreignProperty))
            ->assertNotFound();
    }

    public function test_agent_with_agency_scope_cannot_modify_another_agents_property(): void
    {
        $agency = $this->createAgency();
        $viewer = $this->createUser($agency, [
            'role' => User::ROLE_AGENT,
            'access_scope' => User::ACCESS_AGENCY,
        ]);
        $owner = $this->createUser($agency, ['role' => User::ROLE_AGENT]);
        $property = Property::factory()->for($agency)->create(['assigned_user_id' => $owner->id]);

        $this->actingAs($viewer)->get(route('properties.show', $property))->assertOk();
        $this->actingAs($viewer)
            ->put(route('properties.update', $property), $this->propertyPayload())
            ->assertForbidden();
        $this->actingAs($viewer)
            ->patch(route('properties.archive', $property))
            ->assertForbidden();
    }

    public function test_list_marks_properties_as_the_current_navigation_item(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)
            ->get('/properties')
            ->assertOk()
            ->assertSee('href="'.route('properties.index').'"', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_rent_property_stores_equivalent_rent_snapshot(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload([
            'deal_type' => 'rent',
            'sale_price' => null,
            'deposit_amount' => '۱۰۰,۰۰۰,۰۰۰',
            'monthly_rent' => '۲,۰۰۰,۰۰۰',
        ]))->assertRedirect();

        $property = Property::query()->firstOrFail();

        // ۳٪ از ۱۰۰ میلیون = ۳٬۰۰۰٬۰۰۰ + ۲٬۰۰۰٬۰۰۰ اجاره = ۵٬۰۰۰٬۰۰۰
        $this->assertSame(5_000_000, $property->equivalent_rent);
        $this->assertSame(3.0, $property->equivalent_rent_rate);
    }

    public function test_sale_property_has_no_equivalent_rent(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload())->assertRedirect();

        $property = Property::query()->firstOrFail();

        $this->assertNull($property->equivalent_rent);
        $this->assertNull($property->equivalent_rent_rate);
    }

    public function test_rent_property_uses_the_agency_rate(): void
    {
        $agency = $this->createAgency();
        $agency->forceFill(['deposit_rent_rate' => 5.00])->save();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload([
            'deal_type' => 'rent',
            'sale_price' => null,
            'deposit_amount' => '۱۰۰,۰۰۰,۰۰۰',
            'monthly_rent' => null,
        ]))->assertRedirect();

        $property = Property::query()->firstOrFail();

        $this->assertSame(5_000_000, $property->equivalent_rent);
        $this->assertSame(5.0, $property->equivalent_rent_rate);
    }

    public function test_changing_agency_rate_does_not_alter_existing_property_snapshot(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload([
            'deal_type' => 'rent',
            'sale_price' => null,
            'deposit_amount' => '۱۰۰,۰۰۰,۰۰۰',
            'monthly_rent' => null,
        ]))->assertRedirect();

        $property = Property::query()->firstOrFail();
        $this->assertSame(3_000_000, $property->equivalent_rent);

        $agency->forceFill(['deposit_rent_rate' => 5.00])->save();

        $this->assertSame(3_000_000, $property->refresh()->equivalent_rent);
        $this->assertSame(3.0, $property->equivalent_rent_rate);
    }

    public function test_show_displays_equivalent_rent_title(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)->post('/properties', $this->propertyPayload([
            'deal_type' => 'rent',
            'sale_price' => null,
            'deposit_amount' => '۱۰۰,۰۰۰,۰۰۰',
            'monthly_rent' => '۲,۰۰۰,۰۰۰',
        ]))->assertRedirect();

        $property = Property::query()->firstOrFail();

        $this->actingAs($manager)
            ->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('اجارهٔ معادل (تخمینی)');
    }
}
