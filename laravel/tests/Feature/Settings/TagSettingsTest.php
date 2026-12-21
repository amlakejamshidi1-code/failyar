<?php

namespace Tests\Feature\Settings;

use App\Models\Agency;
use App\Models\Property;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class TagSettingsTest extends TestCase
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

    public function test_agents_cannot_access_tag_settings(): void
    {
        $agent = $this->createUser($this->agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)->get(route('settings.tags.index'))->assertForbidden();
        $this->actingAs($agent)
            ->post(route('settings.tags.store'), ['name' => 'ویژه'])
            ->assertForbidden();
    }

    public function test_manager_sees_the_empty_state(): void
    {
        $this->actingAs($this->manager)
            ->get(route('settings.tags.index'))
            ->assertOk()
            ->assertSee('هنوز برچسبی تعریف نشده است.');
    }

    public function test_manager_can_create_a_tag(): void
    {
        $this->actingAs($this->manager)
            ->post(route('settings.tags.store'), ['name' => 'ویژه'])
            ->assertRedirect(route('settings.tags.index'))
            ->assertSessionHas('status');

        $tag = Tag::query()->firstOrFail();

        $this->assertSame('ویژه', $tag->name);
        $this->assertSame($this->agency->id, $tag->agency_id);
        $this->assertTrue($tag->is_active);

        $this->actingAs($this->manager)
            ->get(route('settings.tags.index'))
            ->assertOk()
            ->assertSee('ویژه');
    }

    public function test_tag_names_are_unique_within_the_agency(): void
    {
        $this->actingAs($this->manager)
            ->post(route('settings.tags.store'), ['name' => 'فوری'])
            ->assertRedirect(route('settings.tags.index'));

        $this->actingAs($this->manager)
            ->post(route('settings.tags.store'), ['name' => 'فوری'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Tag::query()->where('name', 'فوری')->count());
    }

    public function test_manager_can_edit_update_and_toggle_a_tag(): void
    {
        $tag = Tag::factory()->for($this->agency)->create(['name' => 'قدیمی', 'is_active' => true]);

        $this->actingAs($this->manager)
            ->get(route('settings.tags.edit', $tag))
            ->assertOk()
            ->assertSee('قدیمی');

        $this->actingAs($this->manager)
            ->put(route('settings.tags.update', $tag), ['name' => 'تازه'])
            ->assertRedirect(route('settings.tags.index'));

        $this->assertSame('تازه', $tag->refresh()->name);

        $this->actingAs($this->manager)
            ->patch(route('settings.tags.toggle', $tag))
            ->assertRedirect(route('settings.tags.index'));

        $this->assertFalse($tag->refresh()->is_active);
    }

    public function test_manager_can_reorder_tags(): void
    {
        $first = Tag::factory()->for($this->agency)->create(['sort_order' => 0]);
        $second = Tag::factory()->for($this->agency)->create(['sort_order' => 1]);

        $this->actingAs($this->manager)
            ->post(route('settings.tags.reorder'), [
                'id' => $second->id,
                'direction' => 'up',
            ])
            ->assertRedirect();

        $this->assertSame(1, $first->refresh()->sort_order);
        $this->assertSame(0, $second->refresh()->sort_order);
    }

    public function test_manager_can_save_a_dragged_sort_order(): void
    {
        $first = Tag::factory()->for($this->agency)->create(['name' => 'اول', 'sort_order' => 0]);
        $second = Tag::factory()->for($this->agency)->create(['name' => 'دوم', 'sort_order' => 1]);
        $third = Tag::factory()->for($this->agency)->create(['name' => 'سوم', 'sort_order' => 2]);

        $this->actingAs($this->manager)
            ->post(route('settings.tags.sort'), [
                'ids' => [$second->id, $third->id, $first->id],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $second->refresh()->sort_order);
        $this->assertSame(1, $third->refresh()->sort_order);
        $this->assertSame(2, $first->refresh()->sort_order);

        $this->actingAs($this->manager)
            ->get(route('settings.tags.index'))
            ->assertSeeInOrder(['دوم', 'سوم', 'اول']);
    }

    public function test_sort_rejects_incomplete_duplicate_or_foreign_ids(): void
    {
        $first = Tag::factory()->for($this->agency)->create(['sort_order' => 0]);
        $second = Tag::factory()->for($this->agency)->create(['sort_order' => 1]);
        $foreign = Tag::factory()->for($this->createAgency())->create(['sort_order' => 0]);

        $this->actingAs($this->manager)
            ->post(route('settings.tags.sort'), ['ids' => [$second->id]])
            ->assertNotFound();

        $this->actingAs($this->manager)
            ->post(route('settings.tags.sort'), ['ids' => [$second->id, $second->id]])
            ->assertSessionHasErrors('ids.0');

        $this->actingAs($this->manager)
            ->post(route('settings.tags.sort'), ['ids' => [$second->id, $foreign->id]])
            ->assertNotFound();

        $this->assertSame(0, $first->refresh()->sort_order);
        $this->assertSame(1, $second->refresh()->sort_order);
        $this->assertSame(0, $foreign->refresh()->sort_order);
    }

    public function test_agents_and_guests_cannot_reorder_tags(): void
    {
        $tag = Tag::factory()->for($this->agency)->create(['sort_order' => 0]);
        $agent = $this->createUser($this->agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->post(route('settings.tags.sort'), ['ids' => [$tag->id]])
            ->assertForbidden();

        auth()->logout();

        $this->post(route('settings.tags.sort'), ['ids' => [$tag->id]])
            ->assertRedirect('/login');
    }

    public function test_destroying_a_tag_detaches_it_from_properties(): void
    {
        $tag = Tag::factory()->for($this->agency)->create();
        $property = Property::factory()->for($this->agency)->create();
        $property->tags()->attach($tag->id);

        $this->actingAs($this->manager)
            ->delete(route('settings.tags.destroy', $tag))
            ->assertRedirect(route('settings.tags.index'));

        $this->assertDatabaseMissing('tags', ['id' => $tag->id]);
        $this->assertDatabaseMissing('property_tag', ['tag_id' => $tag->id]);
    }

    public function test_other_agency_tags_return_not_found(): void
    {
        $foreign = Tag::factory()->for($this->createAgency())->create(['name' => 'بیگانه']);

        $this->actingAs($this->manager)->get(route('settings.tags.edit', $foreign))->assertNotFound();
        $this->actingAs($this->manager)
            ->put(route('settings.tags.update', $foreign), ['name' => 'تغییر'])
            ->assertNotFound();
        $this->actingAs($this->manager)
            ->delete(route('settings.tags.destroy', $foreign))
            ->assertNotFound();
    }
}
