<?php

namespace Tests\Feature\Properties;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use App\Support\PropertyImagePaths;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsPropertyData;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PropertyImagePersistTest extends TestCase
{
    use BuildsPropertyData, CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PropertyImagePaths::DISK);
    }

    public function test_creating_a_property_attaches_pending_images(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $token = $this->uploadPending($manager);

        $response = $this->actingAs($manager)->post(route('properties.store'), $this->propertyPayload([
            'image_order' => ['pending-'.$token],
        ]));

        $property = Property::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('properties.show', $property));

        $image = $property->images()->firstOrFail();

        $this->assertSame((int) $agency->id, (int) $image->agency_id);
        $this->assertSame(0, $image->sort_order);
        $this->assertSame(1200, $image->width);
        $this->assertSame(800, $image->height);
        $this->assertSame(1, $property->images()->count());

        Storage::disk(PropertyImagePaths::DISK)->assertExists($image->path);
        Storage::disk(PropertyImagePaths::DISK)->assertExists($image->thumb_path);
        Storage::disk(PropertyImagePaths::DISK)->assertMissing('properties/pending/'.$manager->id.'/'.$token.'/main.webp');

        $this->assertArrayNotHasKey($token, (array) $this->app['session']->get('property_image_pending'));
    }

    public function test_updating_a_property_reorders_removes_and_appends_images(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 2);

        [$first, $second] = $property->images()->get()->all();

        $token = $this->uploadPending($manager);

        $this->actingAs($manager)->put(route('properties.update', $property), $this->propertyPayload([
            'image_order' => ['pending-'.$token, 'existing-'.$second->id, 'existing-'.$first->id],
            'removed_images' => [$first->id],
        ]))->assertRedirect(route('properties.show', $property));

        $images = $property->images()->get();

        $this->assertCount(2, $images);
        $this->assertSame(0, $images->get(0)->sort_order);
        $this->assertSame(1200, $images->get(0)->width);
        $this->assertSame((int) $second->id, (int) $images->get(1)->id);
        $this->assertSame(1, $images->get(1)->sort_order);
        Storage::disk(PropertyImagePaths::DISK)->assertExists($images->get(0)->path);
        Storage::disk(PropertyImagePaths::DISK)->assertMissing($first->path);

        $this->assertDatabaseMissing('property_images', ['id' => $first->id]);
    }

    public function test_expired_pending_tokens_are_rejected(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        $token = $this->uploadPending($manager);
        $this->flushSession();

        $this->actingAs($manager)
            ->from(route('properties.create'))
            ->post(route('properties.store'), $this->propertyPayload([
                'image_order' => ['pending-'.$token],
            ]))
            ->assertRedirect(route('properties.create'))
            ->assertSessionHasErrors('image_order');

        $this->assertSame(0, Property::query()->count());
    }

    public function test_a_property_cannot_hold_more_than_ten_images(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 10);

        $token = $this->uploadPending($manager);

        $order = $property->images()->get()
            ->map(fn (PropertyImage $image): string => 'existing-'.$image->id)
            ->push('pending-'.$token)
            ->all();

        $this->actingAs($manager)
            ->from(route('properties.edit', $property))
            ->put(route('properties.update', $property), $this->propertyPayload([
                'image_order' => $order,
            ]))
            ->assertRedirect(route('properties.edit', $property))
            ->assertSessionHasErrors('image_order');

        $this->assertSame(10, $property->images()->count());
    }

    public function test_only_agency_members_with_access_can_view_a_stored_image(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 1);
        $image = $property->images()->firstOrFail();

        $this->actingAs($manager)
            ->get(route('properties.images.show', [$property, $image]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $this->actingAs($manager)
            ->get(route('properties.images.thumb', [$property, $image]))
            ->assertOk();

        $otherAgencyManager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($otherAgencyManager)
            ->get(route('properties.images.show', [$property, $image]))
            ->assertNotFound();
    }

    public function test_an_advisor_without_access_is_forbidden(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 1);
        $image = $property->images()->firstOrFail();

        $advisor = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($advisor)
            ->get(route('properties.images.show', [$property, $image]))
            ->assertForbidden();
    }

    public function test_an_image_cannot_be_read_through_another_property(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 1);
        $other = $this->createPropertyWithImages($manager, 1);

        $image = $property->images()->firstOrFail();

        $this->actingAs($manager)
            ->get(route('properties.images.show', [$other, $image]))
            ->assertNotFound();
    }

    public function test_images_survive_archive_and_restore(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 2);
        $image = $property->images()->firstOrFail();

        $this->actingAs($manager)->patch(route('properties.archive', $property))->assertRedirect();
        $this->actingAs($manager)->patch(route('properties.restore', $property))->assertRedirect();

        $this->assertSame(2, $property->images()->count());
        Storage::disk(PropertyImagePaths::DISK)->assertExists($image->path);
        Storage::disk(PropertyImagePaths::DISK)->assertExists($image->thumb_path);

        $this->actingAs($manager)
            ->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee(route('properties.images.thumb', [$property, $image]), false);
    }

    public function test_the_index_card_shows_the_cover_image_only_when_one_exists(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $withImage = $this->createPropertyWithImages($manager, 1);
        $this->createPropertyWithImages($manager, 0);

        $image = $withImage->images()->firstOrFail();

        $response = $this->actingAs($manager)->get(route('properties.index'));

        $response->assertOk()
            ->assertSee(route('properties.images.thumb', [$withImage, $image]), false);

        $this->assertSame(1, substr_count($response->getContent(), 'property-card__cover'));
    }

    public function test_the_gallery_exposes_accessible_labels(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 5);

        $this->actingAs($manager)
            ->get(route('properties.show', $property))
            ->assertOk()
            ->assertSee('aria-label="نمایش تصویر ۱ از ۵"', false)
            ->assertSee('aria-label="نمایش ۱ تصویر بیشتر"', false)
            ->assertSee('aria-label="تصویر قبلی"', false)
            ->assertSee('aria-label="بستن نمایش تصویر"', false);
    }

    public function test_the_empty_gallery_shows_no_fabricated_image(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = $this->createPropertyWithImages($manager, 0);

        $html = $this->actingAs($manager)
            ->get(route('properties.show', $property))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<section class="gallery".*?<\/section>/s', $html);

        preg_match('/<section class="gallery".*?<\/section>/s', $html, $matches);

        $this->assertStringContainsString('بدون تصویر', $matches[0]);
        $this->assertStringNotContainsString('<img', $matches[0]);
    }

    private function uploadPending(User $user): string
    {
        return $this->actingAs($user)->post(route('properties.images.pending.store'), [
            'image' => UploadedFile::fake()->image('photo.jpg', 1200, 800),
        ])->assertOk()->json('token');
    }

    private function createPropertyWithImages(User $user, int $count): Property
    {
        // دسترسیِ آژانس‌محور مدل‌ها به کاربر جاری وابسته است.
        $this->actingAs($user);

        $property = Property::factory()->create([
            'agency_id' => $user->agency_id,
            'assigned_user_id' => $user->id,
        ]);

        for ($position = 0; $position < $count; $position++) {
            $name = fake()->uuid();

            Storage::disk(PropertyImagePaths::DISK)->put('properties/test/'.$name.'.webp', 'webp');
            Storage::disk(PropertyImagePaths::DISK)->put('properties/test/'.$name.'-thumb.webp', 'webp');

            PropertyImage::factory()->create([
                'agency_id' => $user->agency_id,
                'property_id' => $property->id,
                'path' => 'properties/test/'.$name.'.webp',
                'thumb_path' => 'properties/test/'.$name.'-thumb.webp',
                'sort_order' => $position,
            ]);
        }

        return $property;
    }
}
