<?php

namespace Tests\Feature\Customers;

use App\Models\Agency;
use App\Models\Amenity;
use App\Models\Customer;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class CustomerAmenitiesTagsTest extends TestCase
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

    public function test_customer_form_lists_only_active_amenities_and_tags_of_the_agency(): void
    {
        Amenity::factory()->for($this->agency)->inactive()->create(['name' => 'استخر غیرفعال']);

        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        Amenity::factory()->for($foreignAgency)->create(['name' => 'سونا بیگانه']);
        Tag::factory()->for($foreignAgency)->create(['name' => 'برچسب بیگانه']);
        $this->actingAs($this->manager);

        $this->get(route('customers.create'))
            ->assertOk()
            ->assertSee('آسانسور')
            ->assertSee('پارکینگ')
            ->assertSee('فوری')
            ->assertSee('ویژه')
            ->assertDontSee('استخر غیرفعال')
            ->assertDontSee('سونا بیگانه')
            ->assertDontSee('برچسب بیگانه');
    }

    public function test_manager_can_create_a_customer_with_amenities_and_tags(): void
    {
        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'amenities' => [$this->elevator->id, $this->parking->id],
            'tags' => [$this->urgent->id],
        ]))->assertRedirect();

        $customer = Customer::query()->firstOrFail();

        $this->assertCount(2, $customer->amenities);
        $this->assertCount(1, $customer->tags);
        $this->assertDatabaseHas('customer_amenity', [
            'customer_id' => $customer->id,
            'amenity_id' => $this->elevator->id,
        ]);
        $this->assertDatabaseHas('customer_tag', [
            'customer_id' => $customer->id,
            'tag_id' => $this->urgent->id,
        ]);
    }

    public function test_manager_can_replace_amenities_and_tags_on_update(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->create();
        $customer->amenities()->attach([$this->elevator->id]);
        $customer->tags()->attach([$this->urgent->id]);

        $this->put(route('customers.update', $customer), array_merge($this->customerPayload(), [
            'amenities' => [$this->parking->id],
            'tags' => [$this->special->id],
        ]))->assertRedirect(route('customers.show', $customer));

        $customer->refresh();

        $this->assertSame([$this->parking->id], $customer->amenities->pluck('id')->all());
        $this->assertSame([$this->special->id], $customer->tags->pluck('id')->all());
    }

    public function test_inactive_or_foreign_amenities_and_tags_are_rejected(): void
    {
        $inactive = Amenity::factory()->for($this->agency)->inactive()->create();

        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        $foreign = Amenity::factory()->for($foreignAgency)->create();
        $foreignTag = Tag::factory()->for($foreignAgency)->create();
        $this->actingAs($this->manager);

        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'amenities' => [$inactive->id],
        ]))->assertSessionHasErrors('amenities.0');

        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'amenities' => [$foreign->id],
        ]))->assertSessionHasErrors('amenities.0');

        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'tags' => [$foreignTag->id],
        ]))->assertSessionHasErrors('tags.0');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_more_than_ten_tags_are_rejected(): void
    {
        $tags = Tag::factory()->count(11)->for($this->agency)->create();

        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'tags' => $tags->pluck('id')->all(),
        ]))->assertSessionHasErrors('tags');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_more_than_fifty_amenities_are_rejected(): void
    {
        $amenities = Amenity::factory()->count(51)->for($this->agency)->create();

        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'amenities' => $amenities->pluck('id')->all(),
        ]))->assertSessionHasErrors('amenities');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_duplicate_amenity_or_tag_ids_are_rejected(): void
    {
        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'amenities' => [$this->elevator->id, $this->elevator->id],
        ]))->assertSessionHasErrors('amenities.1');

        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'tags' => [$this->urgent->id, $this->urgent->id],
        ]))->assertSessionHasErrors('tags.1');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_filter_by_amenities_requires_all_selected(): void
    {
        $both = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری دو امکانه']);
        $both->amenities()->attach([$this->elevator->id, $this->parking->id]);

        $one = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری تک امکانه']);
        $one->amenities()->attach([$this->elevator->id]);

        Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری بدون امکان']);

        $this->get(route('customers.index', [
            'amenities' => [$this->elevator->id, $this->parking->id],
        ]))
            ->assertOk()
            ->assertSee('مشتری دو امکانه')
            ->assertDontSee('مشتری تک امکانه')
            ->assertDontSee('مشتری بدون امکان');
    }

    public function test_filter_by_tags_matches_any_selected_tag(): void
    {
        $urgent = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری فوری']);
        $urgent->tags()->attach([$this->urgent->id]);

        $special = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری ویژه']);
        $special->tags()->attach([$this->special->id]);

        Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری بی برچسب']);

        $this->get(route('customers.index', [
            'tags' => [$this->urgent->id, $this->special->id],
        ]))
            ->assertOk()
            ->assertSee('مشتری فوری')
            ->assertSee('مشتری ویژه')
            ->assertDontSee('مشتری بی برچسب');
    }

    public function test_active_amenity_and_tag_filters_appear_as_chips(): void
    {
        $this->get(route('customers.index', [
            'amenities' => [$this->elevator->id],
            'tags' => [$this->urgent->id],
        ]))
            ->assertOk()
            ->assertSee('امکان: آسانسور')
            ->assertSee('برچسب: فوری');
    }

    public function test_customer_detail_shows_amenities_and_tags(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری دارای امکانات']);
        $customer->amenities()->attach([$this->elevator->id]);
        $customer->tags()->attach([$this->urgent->id]);

        $this->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('امکانات موردنظر')
            ->assertSee('آسانسور')
            ->assertSee('برچسب‌ها')
            ->assertSee('فوری')
            ->assertDontSee('امکانی یا برچسبی برای این مشتری ثبت نشده است.');
    }

    public function test_customer_detail_omits_amenity_and_tag_blocks_when_none(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->create(['name' => 'مشتری ساده']);

        $this->get(route('customers.show', $customer))
            ->assertOk()
            ->assertDontSee('امکانات موردنظر')
            ->assertDontSee('برچسب‌ها');
    }

    public function test_foreign_amenities_and_tags_are_not_offered_in_filters(): void
    {
        $foreignAgency = $this->createAgency();
        $this->actingAs($this->createUser($foreignAgency, ['role' => User::ROLE_MANAGER]));
        Amenity::factory()->for($foreignAgency)->create(['name' => 'امکان آژانس دیگر']);
        Tag::factory()->for($foreignAgency)->create(['name' => 'برچسب آژانس دیگر']);
        $this->actingAs($this->manager);

        $this->get(route('customers.index'))
            ->assertOk()
            ->assertDontSee('امکان آژانس دیگر')
            ->assertDontSee('برچسب آژانس دیگر');
    }

    public function test_merge_into_union_amenities_and_tags_without_detaching_target(): void
    {
        $target = Customer::factory()->forAgency($this->agency->id)->create(['phone' => '09123456789']);
        $target->amenities()->attach([$this->elevator->id]);
        $target->tags()->attach([$this->urgent->id]);

        $this->actingAs($this->manager);
        $this->post(route('customers.store'), array_merge($this->customerPayload(), [
            'phone' => '۰۹۱۲۳۴۵۶۷۸۹',
            'merge_target_id' => $target->id,
            'amenities' => [$this->parking->id],
            'tags' => [$this->special->id],
        ]))->assertRedirect(route('customers.show', $target));

        $target->refresh();

        $this->assertDatabaseCount('customers', 1);
        $this->assertSame([$this->elevator->id, $this->parking->id], $target->amenities->pluck('id')->all());
        $this->assertSame([$this->urgent->id, $this->special->id], $target->tags->pluck('id')->all());
    }

    public function test_deleting_an_amenity_or_tag_detaches_customer_pivot_rows(): void
    {
        $customer = Customer::factory()->forAgency($this->agency->id)->create();
        $customer->amenities()->attach([$this->elevator->id]);
        $customer->tags()->attach([$this->urgent->id]);

        $this->elevator->delete();
        $this->urgent->delete();

        $this->assertDatabaseCount('customer_amenity', 0);
        $this->assertDatabaseCount('customer_tag', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function customerPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'مشتری آزمون',
            'phone' => '۰۹۱۲ ۳۴۵ ۶۷۸۹',
            'type' => 'buyer',
            'notes' => 'توضیح آزمون.',
        ], $overrides);
    }
}
