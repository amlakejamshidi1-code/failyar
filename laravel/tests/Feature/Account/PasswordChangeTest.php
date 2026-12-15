<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class PasswordChangeTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/account/password')->assertRedirect('/login');
        $this->put('/account/password', [])->assertRedirect('/login');
    }

    public function test_page_renders_for_an_authenticated_user(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($user)
            ->get('/account/password')
            ->assertOk()
            ->assertSee('تغییر رمز عبور')
            ->assertSee('رمز فعلی')
            ->assertSee('تکرار رمز جدید');
    }

    public function test_agent_can_open_the_page_even_though_settings_are_manager_only(): void
    {
        // آیتم منو باید برای مشاور هم دیده شود؛ این همان دلیلی است که صفحه
        // بیرون از گروه settings ساخته شده.
        $agency = $this->createAgency();
        $agent = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($agent)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('تغییر رمز عبور');
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => 'not-my-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_confirmation_must_match(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => $this->plainPassword,
                'password' => 'new-password-123',
                'password_confirmation' => 'something-else',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_short_password_is_rejected(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => $this->plainPassword,
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => $this->plainPassword,
                'password' => $this->plainPassword,
                'password_confirmation' => $this->plainPassword,
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_successful_change_stores_a_hash_and_keeps_the_user_signed_in(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)
            ->put('/account/password', [
                'current_password' => $this->plainPassword,
                'password' => 'brand-new-password-9',
                'password_confirmation' => 'brand-new-password-9',
            ])
            ->assertRedirect(route('account.password.edit'))
            ->assertSessionHas('status');

        $fresh = $user->fresh();

        // رمز خام هرگز ذخیره نمی‌شود.
        $this->assertNotSame('brand-new-password-9', $fresh->password);
        $this->assertTrue(Hash::check('brand-new-password-9', $fresh->password));
        $this->assertFalse(Hash::check($this->plainPassword, $fresh->password));

        // کاربر نباید بعد از تغییر رمز از حساب بیرون بیفتد.
        $this->assertAuthenticatedAs($fresh);
    }

    public function test_user_can_log_in_with_the_new_password(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => $this->plainPassword,
            'password' => 'another-password-77',
            'password_confirmation' => 'another-password-77',
        ]);

        auth()->logout();

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => 'another-password-77',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_old_password_no_longer_works(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => $this->plainPassword,
            'password' => 'yet-another-password-4',
            'password_confirmation' => 'yet-another-password-4',
        ]);

        auth()->logout();

        $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_changing_the_password_does_not_touch_other_users(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);
        $other = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($user)->put('/account/password', [
            'current_password' => $this->plainPassword,
            'password' => 'only-mine-password-1',
            'password_confirmation' => 'only-mine-password-1',
        ]);

        $this->assertTrue(Hash::check($this->plainPassword, $other->fresh()->password));
    }
}
