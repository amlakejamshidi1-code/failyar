<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * مدت نشست و کوکی «مرا به خاطر بسپار».
 *
 * این آزمون‌ها عمداً مقادیر پیکربندی را می‌خوانند، نه رفتار گذرا: اگر کسی
 * `SESSION_LIFETIME` یا `AUTH_REMEMBER` را در `.env` برگرداند به مقدار
 * کوتاه، اینجا قرمز می‌شود.
 */
class SessionLifetimeTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_session_lifetime_is_twenty_four_hours(): void
    {
        $this->assertSame(1440, config('session.lifetime'));
    }

    public function test_remember_cookie_lifetime_is_twenty_four_hours(): void
    {
        // لاراول این کلید را در AuthManager می‌خواند و setRememberDuration می‌کند.
        $this->assertSame(1440, config('auth.guards.web.remember'));
    }

    public function test_remember_cookie_lifetime_matches_session_lifetime(): void
    {
        // اگر این دو از هم جدا شوند، کاربری که «مرا به خاطر بسپار» را تیک زده
        // بعد از پایان نشست با کوکی برمی‌گردد و بی‌دلیل بیرون می‌افتد.
        $this->assertSame(
            config('session.lifetime'),
            config('auth.guards.web.remember'),
        );
    }

    public function test_session_does_not_expire_on_browser_close(): void
    {
        $this->assertFalse(config('session.expire_on_close'));
    }

    public function test_remember_checkbox_is_ticked_by_default(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('name="remember" value="1" checked', false);
    }

    public function test_remember_checkbox_stays_unticked_after_a_failed_attempt(): void
    {
        // کاربری که تیک را برداشته و رمز را اشتباه زده، نباید تیک را روشن ببیند.
        $user = $this->createUser($this->createAgency());

        $this->from('/login')
            ->post('/login', [
                'phone' => $user->phone,
                'password' => 'wrong-password',
                'remember' => '0',
            ])
            ->assertRedirect('/login');

        $html = (string) $this->get('/login')->getContent();

        $this->assertStringContainsString('name="remember" value="1"', $html);
        $this->assertStringNotContainsString('name="remember" value="1" checked', $html);
    }

    public function test_recaller_cookie_expires_in_twenty_four_hours(): void
    {
        $user = $this->createUser($this->createAgency());

        $response = $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
            'remember' => '1',
        ]);

        $cookie = $response->getCookie(Auth::guard('web')->getRecallerName(), decrypt: false);

        $this->assertNotNull($cookie, 'کوکی remember ست نشد.');

        // اختلاف تا انقضا باید حدود ۱۴۴۰ دقیقه باشد (چند ثانیه خطای اجرا مجاز است).
        $minutes = ($cookie->getExpiresTime() - now()->getTimestamp()) / 60;

        $this->assertEqualsWithDelta(1440, $minutes, 2);
    }

    public function test_remember_is_not_set_when_the_box_is_unticked(): void
    {
        $user = $this->createUser($this->createAgency());

        $response = $this->post('/login', [
            'phone' => $user->phone,
            'password' => $this->plainPassword,
            'remember' => '0',
        ]);

        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
        $this->assertAuthenticatedAs($user);
    }
}
