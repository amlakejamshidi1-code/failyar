<?php

namespace Tests\Feature\Properties;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PropertyArchiveTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_manager_can_archive_and_restore_a_property(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = Property::factory()->for($agency)->create(['title' => 'ملک قابل آرشیو']);

        $this->actingAs($manager)
            ->patch(route('properties.archive', $property))
            ->assertRedirect(route('properties.show', $property))
            ->assertSessionHas('status');

        $this->assertSame(Property::STATUS_ARCHIVED, $property->refresh()->status);

        $this->actingAs($manager)
            ->get('/properties')
            ->assertOk()
            ->assertDontSee('ملک قابل آرشیو');

        $this->actingAs($manager)
            ->get('/properties?archived=1')
            ->assertOk()
            ->assertSee('ملک قابل آرشیو');

        $this->actingAs($manager)
            ->patch(route('properties.restore', $property))
            ->assertRedirect(route('properties.show', $property));

        $this->assertSame(Property::STATUS_ACTIVE, $property->refresh()->status);

        $this->actingAs($manager)
            ->get('/properties')
            ->assertOk()
            ->assertSee('ملک قابل آرشیو');
    }

    public function test_archive_requires_a_patch_request(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);
        $property = Property::factory()->for($agency)->create();

        $this->actingAs($manager)
            ->get(route('properties.archive', $property))
            ->assertMethodNotAllowed();

        $this->assertSame(Property::STATUS_ACTIVE, $property->refresh()->status);
    }
}
