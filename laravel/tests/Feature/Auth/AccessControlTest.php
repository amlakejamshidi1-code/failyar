<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_guest_cannot_reach_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_guest_cannot_logout(): void
    {
        $this->post('/logout')->assertRedirect('/login');
    }

    public function test_authenticated_user_is_sent_from_root_to_dashboard(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect('/dashboard');
    }

    public function test_authenticated_user_sees_only_own_agency_identity(): void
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
            ->assertSee('مدیر آژانس');
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->actingAs($user)
            ->get('/login')
            ->assertRedirect('/dashboard');
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_logout_also_kills_the_remember_cookie(): void
    {
        // بدون چرخاندن remember_token، کوکی دزدیده‌شده بعد از «خروج» هنوز
        // کاربر را برمی‌گرداند. لاراول این کار را خودش در logout() می‌کند
        // (SessionGuard:679)؛ این آزمون قفلش می‌کند تا آپدیت فریم‌ورک خاموشش نکند.
        $user = $this->createUser($this->createAgency());
        $user->forceFill(['remember_token' => 'token-before-logout'])->save();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $fresh = $user->fresh();

        $this->assertGuest();
        $this->assertNotSame('token-before-logout', $fresh->remember_token);
        $this->assertNotEmpty($fresh->remember_token);
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->createUser($this->createAgency());

        $user->update(['status' => User::STATUS_INACTIVE]);

        $this->actingAs($user->fresh())
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_user_of_deactivated_agency_is_logged_out_on_next_request(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $agency->update(['status' => 'inactive']);

        $this->actingAs($user->fresh())
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
