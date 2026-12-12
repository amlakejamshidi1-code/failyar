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

class PropertyImageUploadTest extends TestCase
{
    use BuildsPropertyData, CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PropertyImagePaths::DISK);
    }

    public function test_guests_cannot_upload_images(): void
    {
        $this->post(route('properties.images.pending.store'), [
            'image' => UploadedFile::fake()->image('a.jpg', 800, 600),
        ])->assertRedirect('/login');
    }

    public function test_manager_can_upload_a_pending_image(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $response = $this->actingAs($manager)->post(route('properties.images.pending.store'), [
            'image' => UploadedFile::fake()->image('photo.jpg', 1200, 800),
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'preview_url', 'delete_url', 'width', 'height']);

        $token = $response->json('token');
        $this->assertIsString($token);
        $this->assertSame(1200, $response->json('width'));

        $pending = $this->app['session']->get('property_image_pending');
        $this->assertArrayHasKey($token, $pending);

        $directory = $pending[$token]['directory'];
        Storage::disk(PropertyImagePaths::DISK)->assertExists($directory.'/main.webp');
        Storage::disk(PropertyImagePaths::DISK)->assertExists($directory.'/thumb.webp');
    }

    public function test_pending_preview_only_works_for_the_owning_session(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $token = $this->actingAs($manager)->post(route('properties.images.pending.store'), [
            'image' => UploadedFile::fake()->image('photo.png', 640, 480),
        ])->json('token');

        $this->actingAs($manager)
            ->get(route('properties.images.pending.show', ['token' => $token]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $this->flushSession();

        $this->actingAs($manager)
            ->get(route('properties.images.pending.show', ['token' => $token]))
            ->assertNotFound();
    }

    public function test_upload_rejects_files_larger_than_three_megabytes(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)
            ->withHeader('Accept', 'application/json')
            ->post(route('properties.images.pending.store'), [
                'image' => UploadedFile::fake()->create('big.jpg', 3200, 'image/jpeg'),
            ])->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_upload_rejects_non_image_files(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)
            ->withHeader('Accept', 'application/json')
            ->post(route('properties.images.pending.store'), [
                'image' => UploadedFile::fake()->create('note.pdf', 40, 'application/pdf'),
            ])->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_upload_rejects_corrupted_images(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($manager)
            ->withHeader('Accept', 'application/json')
            ->post(route('properties.images.pending.store'), [
                'image' => UploadedFile::fake()->create('broken.jpg', 60, 'image/jpeg'),
            ])->assertStatus(422)->assertJsonValidationErrors('image');
    }

    public function test_at_most_ten_pending_images_are_allowed(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        for ($index = 1; $index <= 10; $index++) {
            $this->actingAs($manager)->post(route('properties.images.pending.store'), [
                'image' => UploadedFile::fake()->image('photo-'.$index.'.jpg', 320, 240),
            ])->assertOk();
        }

        $this->actingAs($manager)->post(route('properties.images.pending.store'), [
            'image' => UploadedFile::fake()->image('photo-11.jpg', 320, 240),
        ])->assertStatus(422)->assertJson(['message' => 'حداکثر ۱۰ تصویر برای هر ملک مجاز است.']);
    }

    public function test_deleting_a_pending_image_removes_its_files(): void
    {
        $manager = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $token = $this->actingAs($manager)->post(route('properties.images.pending.store'), [
            'image' => UploadedFile::fake()->image('photo.jpg', 640, 480),
        ])->json('token');

        $directory = $this->app['session']->get('property_image_pending')[$token]['directory'];

        $this->actingAs($manager)
            ->delete(route('properties.images.pending.destroy', ['token' => $token]))
            ->assertOk();

        Storage::disk(PropertyImagePaths::DISK)->assertMissing($directory.'/main.webp');
        $this->assertArrayNotHasKey($token, $this->app['session']->get('property_image_pending'));
    }
}
