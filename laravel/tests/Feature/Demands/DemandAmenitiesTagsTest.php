<?php

namespace Tests\Feature\Demands;

use App\Models\Agency;
use App\Models\Amenity;
use App\Models\Customer;
use App\Models\Demand;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class DemandAmenitiesTagsTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private Agency $agency;

    private User $manager;

    private Amenity $elevator;

    private Amenity $parking;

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

        Amenity::factory()->for($this->agency)->create([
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

    public function test_demand_form_lists_only_active_amenities_and_tags_of_the_agency(): void
    {
        Amenity::factory()->for($this->agency)->inactive()->create(['name' => 'استخر غیرفعال']);

        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        Amenity::factory()->for($foreignAgency)->create(['name' => 'سونا بیگانه']);
        Tag::factory()->for($foreignAgency)->create(['name' => 'برچسب بیگانه']);
        $this->actingAs($this->manager);

        $this->get(route('demands.create'))
            ->assertOk()
            ->assertSee('آسانسور')
            ->assertSee('پارکینگ')
            ->assertSee('فوری')
            ->assertSee('ویژه')
            ->assertDontSee('استخر غیرفعال')
            ->assertDontSee('سونا بیگانه')
            ->assertDontSee('برچسب بیگانه');
    }

    public function test_manager_can_create_a_demand_with_amenities_and_tags(): void
    {
        $this->post(route('demands.store'), array_merge($this->demandPayload(), [
            'amenities' => [$this->elevator->id, $this->parking->id],
            'tags' => [$this->urgent->id],
        ]))->assertRedirect(route('demands.index'));

        $demand = Demand::query()->firstOrFail();

        $this->assertCount(2, $demand->amenities);
        $this->assertCount(1, $demand->tags);
        $this->assertDatabaseHas('demand_amenity', [
            'demand_id' => $demand->id,
            'amenity_id' => $this->elevator->id,
        ]);
        $this->assertDatabaseHas('demand_tag', [
            'demand_id' => $demand->id,
            'tag_id' => $this->urgent->id,
        ]);
    }

    public function test_manager_can_replace_amenities_and_tags_on_update(): void
    {
        $demand = $this->makeDemand();
        $demand->amenities()->attach([$this->elevator->id]);
        $demand->tags()->attach([$this->urgent->id]);

        $this->put(route('demands.update', $demand), array_merge($this->demandPayload(), [
            'amenities' => [$this->parking->id],
            'tags' => [$this->special->id],
        ]))->assertRedirect(route('demands.index'));

        $demand->refresh();

        $this->assertSame([$this->parking->id], $demand->amenities->pluck('id')->all());
        $this->assertSame([$this->special->id], $demand->tags->pluck('id')->all());
    }

    public function test_inactive_or_foreign_amenities_and_tags_are_rejected(): void
    {
        $inactive = Amenity::factory()->for($this->agency)->inactive()->create();

        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        $foreign = Amenity::factory()->for($foreignAgency)->create();
        $foreignTag = Tag::factory()->for($foreignAgency)->create();
        $this->actingAs($this->manager);

        $base = $this->demandPayload();

        $this->post(route('demands.store'), array_merge($base, [
            'amenities' => [$inactive->id],
        ]))->assertSessionHasErrors('amenities.0');

        $this->post(route('demands.store'), array_merge($base, [
            'amenities' => [$foreign->id],
        ]))->assertSessionHasErrors('amenities.0');

        $this->post(route('demands.store'), array_merge($base, [
            'tags' => [$foreignTag->id],
        ]))->assertSessionHasErrors('tags.0');

        $this->assertDatabaseCount('demands', 0);
    }

    public function test_more_than_ten_tags_are_rejected(): void
    {
        $tags = Tag::factory()->count(11)->for($this->agency)->create();

        $this->post(route('demands.store'), array_merge($this->demandPayload(), [
            'tags' => $tags->pluck('id')->all(),
        ]))->assertSessionHasErrors('tags');

        $this->assertDatabaseCount('demands', 0);
    }

    public function test_more_than_fifty_amenities_are_rejected(): void
    {
        $amenities = Amenity::factory()->count(51)->for($this->agency)->create();

        $this->post(route('demands.store'), array_merge($this->demandPayload(), [
            'amenities' => $amenities->pluck('id')->all(),
        ]))->assertSessionHasErrors('amenities');

        $this->assertDatabaseCount('demands', 0);
    }

    public function test_duplicate_amenity_or_tag_ids_are_rejected(): void
    {
        $this->post(route('demands.store'), array_merge($this->demandPayload(), [
            'amenities' => [$this->elevator->id, $this->elevator->id],
        ]))->assertSessionHasErrors('amenities.1');

        $this->post(route('demands.store'), array_merge($this->demandPayload(), [
            'tags' => [$this->urgent->id, $this->urgent->id],
        ]))->assertSessionHasErrors('tags.1');

        $this->assertDatabaseCount('demands', 0);
    }

    public function test_filter_by_amenities_requires_all_selected(): void
    {
        $both = $this->makeDemandFor('متقاضی دو امکانه');
        $both->amenities()->attach([$this->elevator->id, $this->parking->id]);

        $one = $this->makeDemandFor('متقاضی تک امکانه');
        $one->amenities()->attach([$this->elevator->id]);

        $none = $this->makeDemandFor('متقاضی بدون امکان');

        $this->get(route('demands.index', [
            'amenities' => [$this->elevator->id, $this->parking->id],
        ]))
            ->assertOk()
            ->assertSee('متقاضی دو امکانه')
            ->assertDontSee('متقاضی تک امکانه')
            ->assertDontSee('متقاضی بدون امکان');
    }

    public function test_filter_by_tags_matches_any_selected_tag(): void
    {
        $urgent = $this->makeDemandFor('متقاضی فوری');
        $urgent->tags()->attach([$this->urgent->id]);

        $special = $this->makeDemandFor('متقاضی ویژه');
        $special->tags()->attach([$this->special->id]);

        $this->makeDemandFor('متقاضی بی برچسب');

        $this->get(route('demands.index', [
            'tags' => [$this->urgent->id, $this->special->id],
        ]))
            ->assertOk()
            ->assertSee('متقاضی فوری')
            ->assertSee('متقاضی ویژه')
            ->assertDontSee('متقاضی بی برچسب');
    }

    public function test_active_amenity_and_tag_filters_appear_as_chips(): void
    {
        $this->get(route('demands.index', [
            'amenities' => [$this->elevator->id],
            'tags' => [$this->urgent->id],
        ]))
            ->assertOk()
            ->assertSee('امکان: آسانسور')
            ->assertSee('برچسب: فوری');
    }

    public function test_demand_card_shows_three_tags_and_a_remainder_counter(): void
    {
        $demand = $this->makeDemandFor('متقاضی چهار برچسبه');
        $extraTags = Tag::factory()->count(3)->for($this->agency)->create();

        $demand->tags()->attach([
            $this->urgent->id,
            $this->special->id,
            $extraTags[0]->id,
            $extraTags[1]->id,
        ]);
        $demand->amenities()->attach([$this->elevator->id, $this->parking->id]);

        $this->get(route('demands.index'))
            ->assertOk()
            ->assertSee('متقاضی چهار برچسبه')
            ->assertSee('فوری')
            ->assertSee('ویژه')
            ->assertSee('+۱')
            ->assertSee('۲ امکان');
    }

    public function test_foreign_amenities_and_tags_are_not_offered_in_filters(): void
    {
        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        Amenity::factory()->for($foreignAgency)->create(['name' => 'امکان آژانس دیگر']);
        Tag::factory()->for($foreignAgency)->create(['name' => 'برچسب آژانس دیگر']);
        $this->actingAs($this->manager);

        $this->get(route('demands.index'))
            ->assertOk()
            ->assertDontSee('امکان آژانس دیگر')
            ->assertDontSee('برچسب آژانس دیگر');
    }

    public function test_deleting_an_amenity_or_tag_detaches_demand_pivot_rows(): void
    {
        $demand = $this->makeDemand();
        $demand->amenities()->attach([$this->elevator->id]);
        $demand->tags()->attach([$this->urgent->id]);

        $this->elevator->delete();
        $this->urgent->delete();

        $this->assertDatabaseCount('demand_amenity', 0);
        $this->assertDatabaseCount('demand_tag', 0);
    }

    private function makeDemandFor(string $customerName): Demand
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->create(['name' => $customerName]);

        return $this->makeDemand(['customer_id' => $customer->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeDemand(array $overrides = []): Demand
    {
        return Demand::factory()
            ->forAgency($this->agency->id)
            ->create(array_merge([
                'customer_id' => Customer::factory()->forAgency($this->agency->id)->create()->id,
                'assigned_user_id' => $this->manager->id,
            ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function demandPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => Customer::factory()->forAgency($this->agency->id)->create()->id,
            'listing_section' => 'residential',
            'deal_type' => 'sale',
            'property_type' => 'apartment',
            'min_price' => '3000000000',
            'max_price' => '6000000000',
            'min_area_sqm' => '80',
            'max_area_sqm' => '150',
            'area_name' => 'سعادت‌آباد',
            'notes' => 'تقاضای آزمون',
        ], $overrides);
    }
}
