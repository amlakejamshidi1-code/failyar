<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class LogoutOtherDevicesTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->post('/account/logout-other-devices', [])->assertRedirect('/login');
    }

    public function test_page_shows_the_button_and_its_password_field(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency, ['role' => User::ROLE_AGENT]);

        $this->actingAs($user)
            ->get('/account/password')
            ->assertOk()
            ->assertSee('خروج از همهٔ دستگاه‌ها')
            ->assertSee('action="'.route('account.logout-other-devices').'"', false)
            ->assertSee('data-confirm', false);
    }

    public function test_wrong_password_is_rejected_and_token_is_untouched(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        // کاربر کوکی remember دارد.
        $user->forceFill(['remember_token' => 'old-token-1234567890'])->save();

        $this->actingAs($user)
            ->post('/account/logout-other-devices', [
                'current_password' => 'not-my-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame('old-token-1234567890', $user->fresh()->remember_token);
        $this->assertAuthenticatedAs($user);
    }

    public function test_correct_password_rotates_the_token_and_logs_the_user_out(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $user->forceFill(['remember_token' => 'old-token-1234567890'])->save();

        $this->actingAs($user)
            ->post('/account/logout-other-devices', [
                'current_password' => $this->plainPassword,
            ])
            ->assertRedirect('/login')
            ->assertSessionHas('status');

        $fresh = $user->fresh();

        $this->assertNotSame('old-token-1234567890', $fresh->remember_token);
        $this->assertNotEmpty($fresh->remember_token);
        $this->assertGuest();
    }

    public function test_other_sessions_of_the_same_user_are_deleted(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);
        $other = $this->createUser($agency, ['phone' => '09120000002']);

        // سه ردیف نشست: دو تا برای این کاربر، یکی برای کاربر دیگر.
        $this->insertSession('session-a', $user->id);
        $this->insertSession('session-b', $user->id);
        $this->insertSession('session-c', $other->id);

        $this->actingAs($user)
            ->post('/account/logout-other-devices', [
                'current_password' => $this->plainPassword,
            ])
            ->assertRedirect('/login');

        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
    }

    public function test_sessions_of_another_user_are_never_touched(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);
        $other = $this->createUser($agency, ['phone' => '09120000003']);

        $this->insertSession('session-other', $other->id);

        $this->actingAs($user)
            ->post('/account/logout-other-devices', [
                'current_password' => $this->plainPassword,
            ]);

        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
    }

    public function test_the_success_message_is_shown_on_the_login_page(): void
    {
        // پیام روی صفحهٔ ورود رندر می‌شود؛ بدون آن، کاربر نمی‌فهمد چرا بیرون افتاده.
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)
            ->post('/account/logout-other-devices', [
                'current_password' => $this->plainPassword,
            ])
            ->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('همهٔ دستگاه‌ها از حساب شما خارج شدند');
    }

    public function test_current_password_is_required(): void
    {
        $agency = $this->createAgency();
        $user = $this->createUser($agency);

        $this->actingAs($user)
            ->post('/account/logout-other-devices', [])
            ->assertSessionHasErrors('current_password');
    }

    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->getTimestamp(),
        ]);
    }
}
