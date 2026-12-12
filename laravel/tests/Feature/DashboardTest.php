<?php

namespace Tests\Feature;

use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_dashboard_renders_the_shared_shell(): void
    {
        $user = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('id="app-shell"', false)
            ->assertSee('data-sidebar-toggle', false)
            ->assertSee('data-drawer-open', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('id="main-content"', false);
    }

    public function test_dashboard_shows_the_authenticated_identity_and_logout(): void
    {
        $agency = $this->createAgency(['name' => 'آژانس نمونهٔ آزمون']);
        $user = $this->createUser($agency, [
            'name' => 'کاربر آزمون',
            'role' => User::ROLE_MANAGER,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('کاربر آزمون')
            ->assertSee('آژانس نمونهٔ آزمون')
            ->assertSee('مدیر آژانس')
            ->assertSee(route('logout'), false);
    }

    public function test_manager_sees_the_settings_navigation_item(): void
    {
        $user = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('تنظیمات');
    }

    public function test_agent_does_not_see_the_settings_navigation_item(): void
    {
        $user = $this->createUser($this->createAgency(), ['role' => User::ROLE_AGENT]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('تنظیمات');
    }

    public function test_built_modules_are_links(): void
    {
        $user = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('href="'.route('properties.index').'"', false)
            ->assertSee('href="'.route('customers.index').'"', false)
            ->assertSee('href="'.route('demands.index').'"', false)
            ->assertSee('href="'.route('calendar.index').'"', false)
            ->assertSee('href="'.route('matching.index').'"', false);
    }

    public function test_dashboard_counts_todays_and_overdue_follow_ups(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 10, 0, 0, 'Asia/Tehran'));

        $agency = $this->createAgency();
        $user = $this->createUser($agency, ['role' => User::ROLE_MANAGER, 'access_scope' => User::ACCESS_AGENCY]);

        FollowUp::factory()->forAgency($agency->id)->assignedTo($user->id)->create(['due_at' => '2026-12-12 06:30:00']);
        FollowUp::factory()->forAgency($agency->id)->assignedTo($user->id)->overdue()->create();
        FollowUp::factory()->forAgency($agency->id)->assignedTo($user->id)->overdue()->completed()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertViewHas('followUpTodayCount', 1);
        $response->assertViewHas('overdueFollowUpCount', 1);
        $response->assertSee('پیگیری‌های امروز');

        Carbon::setTestNow();
    }

    public function test_dashboard_contains_no_sample_data_from_the_reference_design(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee('P-1042')
            ->assertDontSee('آژانس پارس')
            ->assertDontSee('کوروش احمدی')
            ->assertDontSee('پنت‌هاوس نیاوران');
    }

    public function test_dashboard_states_are_explicit_when_modules_are_missing(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('پس از فعال‌شدن ماژول')
            ->assertSee('هنوز موردی ثبت نشده است.')
            ->assertSee('هنوز ملکی ثبت نشده است.');
    }
}
