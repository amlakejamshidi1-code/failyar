<?php

namespace Tests\Feature\Properties;

use App\Models\Property;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PropertyDashboardTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_dashboard_counts_active_properties_of_the_agency_only(): void
    {
        $agency = $this->createAgency();
        $manager = $this->createUser($agency, ['role' => User::ROLE_MANAGER]);

        Property::factory()->for($agency)->create(['title' => 'فایل فعال یک', 'sale_price' => 1_000_000_000]);
        Property::factory()->for($agency)->create(['title' => 'فایل فعال دو', 'sale_price' => 3_000_000_000]);
        Property::factory()->for($agency)->archived()->create(['title' => 'فایل آرشیوی']);

        $foreignAgency = $this->createAgency();
        Property::factory()->for($foreignAgency)->create([
            'title' => 'فایل آژانس دیگر',
            'sale_price' => 90_000_000_000,
        ]);

        $this->actingAs($manager)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('فایل فعال یک')
            ->assertSee('فایل فعال دو')
            ->assertDontSee('فایل آژانس دیگر')
            ->assertViewHas('activePropertyCount', 2);
    }

    public function test_agent_dashboard_only_counts_assigned_properties(): void
    {
        $agency = $this->createAgency();
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT]);
        $colleague = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        Property::factory()->for($agency)->create([
            'title' => 'فایل خودم',
            'assigned_user_id' => $agent->id,
        ]);
        Property::factory()->for($agency)->create([
            'title' => 'فایل همکار',
            'assigned_user_id' => $colleague->id,
        ]);

        $this->actingAs($agent)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('فایل خودم')
            ->assertDontSee('فایل همکار')
            ->assertViewHas('activePropertyCount', 1);
    }
}
