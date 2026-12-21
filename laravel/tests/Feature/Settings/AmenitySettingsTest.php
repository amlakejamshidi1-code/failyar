<?php

namespace Tests\Feature\Settings;

use App\Models\Agency;
use App\Models\Amenity;
use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AmenitySettingsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = $this->createAgency();
        $this->manager = $this->createUser($this->agency, ['role' => User::ROLE_MANAGER]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.amenities.index'))->assertRedirect('/login');
    }

    public function test_agents_cannot_access_amenity_settings(): void
    {
        $agent = $this->createUser($this->agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)->get(route('settings.amenities.index'))->assertForbidden();
        $this->actingAs($agent)->get(route('settings.amenities.create'))->assertForbidden();
        $this->actingAs($agent)
            ->post(route('settings.amenities.store'), ['name' => 'آسانسور', 'group' => 'general'])
            ->assertForbidden();
    }

    public function test_manager_sees_the_empty_state(): void
    {
        $this->actingAs($this->manager)
            ->get(route('settings.amenities.index'))
            ->assertOk()
            ->assertSee('هنوز امکانی تعریف نشده است.');
    }

    public function test_create_page_lists_the_fixed_groups(): void
    {
        $this->actingAs($this->manager)
            ->get(route('settings.amenities.create'))
            ->assertOk()
            ->assertSee('عمومی')
            ->assertSee('امنیت و ایمنی')
            ->assertSee('راحتی و رفاه')
            ->assertSee('سرویس و زیرساخت')
            ->assertSee('سایر');
    }

    public function test_manager_can_create_an_amenity_for_the_own_agency(): void
    {
        $this->actingAs($this->manager)
            ->post(route('settings.amenities.store'), [
                'name' => 'آسانسور',
                'group' => 'general',
            ])
            ->assertRedirect(route('settings.amenities.index'))
            ->assertSessionHas('status');

        $amenity = Amenity::query()->firstOrFail();

        $this->assertSame('آسانسور', $amenity->name);
        $this->assertNotSame('', $amenity->slug);
        $this->assertSame('general', $amenity->group);
        $this->assertSame($this->agency->id, $amenity->agency_id);
        $this->assertTrue($amenity->is_active);

        $this->actingAs($this->manager)
            ->get(route('settings.amenities.index'))
            ->assertOk()
            ->assertSee('آسانسور')
            ->assertSee('عمومی');
    }

    public function test_names_are_unique_within_the_agency_but_not_across_agencies(): void
    {
        $otherAgency = $this->createAgency();
        Amenity::factory()->for($otherAgency)->create(['name' => 'پارکینگ']);

        $this->actingAs($this->manager)
            ->post(route('settings.amenities.store'), ['name' => 'پارکینگ', 'group' => 'general'])
            ->assertRedirect(route('settings.amenities.index'));

        $this->actingAs($this->manager)
            ->post(route('settings.amenities.store'), ['name' => 'پارکینگ', 'group' => 'general'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Amenity::query()->where('name', 'پارکینگ')->count());
    }

    public function test_manager_can_edit_and_update_an_amenity(): void
    {
        $amenity = Amenity::factory()->for($this->agency)->create([
            'name' => 'انباری',
            'group' => 'general',
        ]);

        $this->actingAs($this->manager)
            ->get(route('settings.amenities.edit', $amenity))
            ->assertOk()
            ->assertSee('انباری');

        $this->actingAs($this->manager)
            ->put(route('settings.amenities.update', $amenity), [
                'name' => 'انباری مجزا',
                'group' => 'utility',
            ])
            ->assertRedirect(route('settings.amenities.index'));

        $amenity->refresh();

        $this->assertSame('انباری مجزا', $amenity->name);
        $this->assertSame('utility', $amenity->group);
    }

    public function test_manager_can_toggle_an_amenity(): void
    {
        $amenity = Amenity::factory()->for($this->agency)->create(['is_active' => true]);

        $this->actingAs($this->manager)
            ->patch(route('settings.amenities.toggle', $amenity))
            ->assertRedirect(route('settings.amenities.index'));

        $this->assertFalse($amenity->refresh()->is_active);
    }

    public function test_manager_can_reorder_amenities(): void
    {
        $first = Amenity::factory()->for($this->agency)->create(['name' => 'اول', 'sort_order' => 0]);
        $second = Amenity::factory()->for($this->agency)->create(['name' => 'دوم', 'sort_order' => 1]);
        $third = Amenity::factory()->for($this->agency)->create(['name' => 'سوم', 'sort_order' => 2]);

        $this->actingAs($this->manager)
            ->post(route('settings.amenities.reorder'), [
                'id' => $third->id,
                'direction' => 'up',
            ])
            ->assertRedirect();

        $this->assertSame(0, $first->refresh()->sort_order);
        $this->assertSame(2, $second->refresh()->sort_order);
        $this->assertSame(1, $third->refresh()->sort_order);
    }

    public function test_manager_can_save_a_dragged_sort_order(): void
    {
        $first = Amenity::factory()->for($this->agency)->create(['name' => 'اول', 'sort_order' => 0]);
        $second = Amenity::factory()->for($this->agency)->create(['name' => 'دوم', 'sort_order' => 1]);
        $third = Amenity::factory()->for($this->agency)->create(['name' => 'سوم', 'sort_order' => 2]);

        $this->actingAs($this->manager)
            ->post(route('settings.amenities.sort'), [
                'ids' => [$third->id, $first->id, $second->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $third->refresh()->sort_order);
        $this->assertSame(1, $first->refresh()->sort_order);
        $this->assertSame(2, $second->refresh()->sort_order);

        $this->actingAs($this->manager)
            ->get(route('settings.amenities.index'))
            ->assertSeeInOrder(['سوم', 'اول', 'دوم']);
    }

    public function test_sort_rejects_incomplete_duplicate_or_foreign_ids(): void
    {
        $first = Amenity::factory()->for($this->agency)->create(['sort_order' => 0]);
        $second = Amenity::factory()->for($this->agency)->create(['sort_order' => 1]);
        $foreign = Amenity::factory()->for($this->createAgency())->create(['sort_order' => 0]);

        $this->actingAs($this->manager)
            ->post(route('settings.amenities.sort'), ['ids' => [$second->id]])
            ->assertNotFound();

        $this->actingAs($this->manager)
            ->post(route('settings.amenities.sort'), ['ids' => [$second->id, $second->id]])
            ->assertSessionHasErrors('ids.0');

        $this->actingAs($this->manager)
            ->post(route('settings.amenities.sort'), ['ids' => [$second->id, $foreign->id]])
            ->assertNotFound();

        $this->assertSame(0, $first->refresh()->sort_order);
        $this->assertSame(1, $second->refresh()->sort_order);
        $this->assertSame(0, $foreign->refresh()->sort_order);
    }

    public function test_agents_and_guests_cannot_reorder_amenities(): void
    {
        $amenity = Amenity::factory()->for($this->agency)->create(['sort_order' => 0]);
        $agent = $this->createUser($this->agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->post(route('settings.amenities.sort'), ['ids' => [$amenity->id]])
            ->assertForbidden();

        auth()->logout();

        $this->post(route('settings.amenities.sort'), ['ids' => [$amenity->id]])
            ->assertRedirect('/login');
    }

    public function test_destroying_an_amenity_detaches_it_from_properties(): void
    {
        $amenity = Amenity::factory()->for($this->agency)->create();
        $property = Property::factory()->for($this->agency)->create();
        $property->amenities()->attach($amenity->id);

        $this->actingAs($this->manager)
            ->delete(route('settings.amenities.destroy', $amenity))
            ->assertRedirect(route('settings.amenities.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('amenities', ['id' => $amenity->id]);
        $this->assertDatabaseMissing('property_amenity', ['amenity_id' => $amenity->id]);
    }

    public function test_other_agency_amenities_return_not_found(): void
    {
        $foreign = Amenity::factory()->for($this->createAgency())->create(['name' => 'بیگانه']);

        $this->actingAs($this->manager)->get(route('settings.amenities.edit', $foreign))->assertNotFound();
        $this->actingAs($this->manager)
            ->put(route('settings.amenities.update', $foreign), ['name' => 'تغییر', 'group' => 'general'])
            ->assertNotFound();
        $this->actingAs($this->manager)
            ->patch(route('settings.amenities.toggle', $foreign))
            ->assertNotFound();
        $this->actingAs($this->manager)
            ->delete(route('settings.amenities.destroy', $foreign))
            ->assertNotFound();
    }
}
