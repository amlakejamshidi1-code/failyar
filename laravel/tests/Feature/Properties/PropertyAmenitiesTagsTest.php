<?php

namespace Tests\Feature\Properties;

use App\Models\Agency;
use App\Models\Amenity;
use App\Models\Property;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPropertyData;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PropertyAmenitiesTagsTest extends TestCase
{
    use BuildsPropertyData, CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private User $manager;

    private Amenity $elevator;

    private Amenity $parking;

    private Amenity $balcony;

    private Tag $urgent;

    private Tag $special;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agency = $this->createAgency();
        $this->manager = $this->createUser($this->agency, ['role' => User::ROLE_MANAGER]);

        $this->actingAs($this->manager);

        $this->elevator = Amenity::factory()->for($this->agency)->create([
            'name' => 'آسانسور',
            'group' => 'general',
            'sort_order' => 0,
        ]);

        $this->parking = Amenity::factory()->for($this->agency)->create([
            'name' => 'پارکینگ',
            'group' => 'general',
            'sort_order' => 1,
        ]);

        $this->balcony = Amenity::factory()->for($this->agency)->create([
            'name' => 'بالکن',
            'group' => 'comfort',
            'sort_order' => 2,
        ]);

        $this->urgent = Tag::factory()->for($this->agency)->create([
            'name' => 'فوری',
            'sort_order' => 0,
        ]);

        $this->special = Tag::factory()->for($this->agency)->create([
            'name' => 'ویژه',
            'sort_order' => 1,
        ]);
    }

    public function test_property_form_lists_only_active_amenities_and_tags_of_the_agency(): void
    {
        Amenity::factory()->for($this->agency)->inactive()->create(['name' => 'استخر غیرفعال']);

        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        Amenity::factory()->for($foreignAgency)->create(['name' => 'سونا بیگانه']);
        Tag::factory()->for($foreignAgency)->create(['name' => 'برچسب بیگانه']);
        $this->actingAs($this->manager);

        $this->get(route('properties.create'))
            ->assertOk()
            ->assertSee('آسانسور')
            ->assertSee('پارکینگ')
            ->assertSee('فوری')
            ->assertSee('ویژه')
            ->assertDontSee('استخر غیرفعال')
            ->assertDontSee('سونا بیگانه')
            ->assertDontSee('برچسب بیگانه');
    }

    public function test_manager_can_create_a_property_with_amenities_and_tags(): void
    {
        $this->post('/properties', $this->propertyPayload([
            'amenities' => [$this->elevator->id, $this->parking->id],
            'tags' => [$this->urgent->id],
        ]))->assertRedirect();

        $property = Property::query()->firstOrFail();

        $this->assertCount(2, $property->amenities);
        $this->assertCount(1, $property->tags);
        $this->assertDatabaseHas('property_amenity', [
            'property_id' => $property->id,
            'amenity_id' => $this->elevator->id,
        ]);
        $this->assertDatabaseHas('property_tag', [
            'property_id' => $property->id,
            'tag_id' => $this->urgent->id,
        ]);
    }

    public function test_manager_can_replace_amenities_and_tags_on_update(): void
    {
        $property = Property::factory()->for($this->agency)->create();
        $property->amenities()->attach([$this->elevator->id]);
        $property->tags()->attach([$this->urgent->id]);

        $this->put(route('properties.update', $property), $this->propertyPayload([
            'amenities' => [$this->parking->id],
            'tags' => [$this->special->id],
        ]))->assertRedirect(route('properties.show', $property));

        $property->refresh();

        $this->assertSame([$this->parking->id], $property->amenities->pluck('id')->all());
        $this->assertSame([$this->special->id], $property->tags->pluck('id')->all());
    }

    public function test_inactive_or_foreign_amenities_and_tags_are_rejected(): void
    {
        $inactive = Amenity::factory()->for($this->agency)->inactive()->create();

        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        $foreign = Amenity::factory()->for($foreignAgency)->create();
        $foreignTag = Tag::factory()->for($foreignAgency)->create();
        $this->actingAs($this->manager);

        $this->post('/properties', $this->propertyPayload([
            'amenities' => [$inactive->id],
        ]))->assertSessionHasErrors('amenities.0');

        $this->post('/properties', $this->propertyPayload([
            'amenities' => [$foreign->id],
        ]))->assertSessionHasErrors('amenities.0');

        $this->post('/properties', $this->propertyPayload([
            'tags' => [$foreignTag->id],
        ]))->assertSessionHasErrors('tags.0');

        $this->assertDatabaseCount('properties', 0);
    }

    public function test_more_than_ten_tags_are_rejected(): void
    {
        $tags = Tag::factory()->count(11)->for($this->agency)->create();

        $this->post('/properties', $this->propertyPayload([
            'tags' => $tags->pluck('id')->all(),
        ]))->assertSessionHasErrors('tags');

        $this->assertDatabaseCount('properties', 0);
    }

    public function test_filter_by_amenities_requires_all_selected(): void
    {
        $both = Property::factory()->for($this->agency)->create(['title' => 'ملک دو امکانه']);
        $both->amenities()->attach([$this->elevator->id, $this->parking->id]);

        $one = Property::factory()->for($this->agency)->create(['title' => 'ملک تک امکانه']);
        $one->amenities()->attach([$this->elevator->id]);

        Property::factory()->for($this->agency)->create(['title' => 'ملک بدون امکان']);

        $this->get(route('properties.index', [
            'amenities' => [$this->elevator->id, $this->parking->id],
        ]))
            ->assertOk()
            ->assertSee('ملک دو امکانه')
            ->assertDontSee('ملک تک امکانه')
            ->assertDontSee('ملک بدون امکان');
    }

    public function test_filter_by_tags_matches_any_selected_tag(): void
    {
        $urgent = Property::factory()->for($this->agency)->create(['title' => 'ملک فوری']);
        $urgent->tags()->attach([$this->urgent->id]);

        $special = Property::factory()->for($this->agency)->create(['title' => 'ملک ویژه']);
        $special->tags()->attach([$this->special->id]);

        Property::factory()->for($this->agency)->create(['title' => 'ملک بی برچسب']);

        $this->get(route('properties.index', [
            'tags' => [$this->urgent->id, $this->special->id],
        ]))
            ->assertOk()
            ->assertSee('ملک فوری')
            ->assertSee('ملک ویژه')
            ->assertDontSee('ملک بی برچسب');
    }

    public function test_active_amenity_and_tag_filters_appear_as_chips(): void
    {
        $this->get(route('properties.index', [
            'amenities' => [$this->elevator->id, $this->parking->id],
            'tags' => [$this->urgent->id],
        ]))
            ->assertOk()
            ->assertSee('امکان: آسانسور')
            ->assertSee('امکان: پارکینگ')
            ->assertSee('برچسب: فوری');
    }

    public function test_property_detail_shows_amenities_grouped_and_tags(): void
    {
        $property = Property::factory()->for($this->agency)->create(['title' => 'ملک دارای امکانات']);
        $property->amenities()->attach([$this->elevator->id, $this->balcony->id]);
        $property->tags()->attach([$this->urgent->id]);

        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('عمومی')
            ->assertSee('راحتی و رفاه')
            ->assertSee('آسانسور')
            ->assertSee('بالکن')
            ->assertSee('برچسب‌ها')
            ->assertSee('فوری')
            ->assertDontSee('امکانی یا برچسبی برای این ملک ثبت نشده است.');
    }

    public function test_property_detail_shows_the_empty_state_without_amenities_and_tags(): void
    {
        $property = Property::factory()->for($this->agency)->create();

        $this->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('امکانی یا برچسبی برای این ملک ثبت نشده است.');
    }

    public function test_property_card_shows_three_tags_and_a_remainder_counter(): void
    {
        $property = Property::factory()->for($this->agency)->create(['title' => 'ملک چهار برچسبه']);
        $extraTags = Tag::factory()->count(3)->for($this->agency)->create();

        $property->tags()->attach([
            $this->urgent->id,
            $this->special->id,
            $extraTags[0]->id,
            $extraTags[1]->id,
        ]);

        $this->get(route('properties.index'))
            ->assertOk()
            ->assertSee('ملک چهار برچسبه')
            ->assertSee('+۱');
    }

    public function test_foreign_amenities_and_tags_are_not_offered_in_filters(): void
    {
        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        Amenity::factory()->for($foreignAgency)->create(['name' => 'امکان آژانس دیگر']);
        Tag::factory()->for($foreignAgency)->create(['name' => 'برچسب آژانس دیگر']);
        $this->actingAs($this->manager);

        $this->get(route('properties.index'))
            ->assertOk()
            ->assertDontSee('امکان آژانس دیگر')
            ->assertDontSee('برچسب آژانس دیگر');
    }
}
