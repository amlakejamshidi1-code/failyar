<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * صفحهٔ عمومی محصول در `/`.
 *
 * پیش از این، `/` مستقیم به `/dashboard` می‌رفت و مهمان هیچ صفحه‌ای برای
 * دیدن نداشت. این تست‌ها قرارداد تازه را قفل می‌کنند: مهمان صفحهٔ معرفی
 * می‌بیند، کاربر واردشده به داشبورد می‌رود.
 */
class LandingPageTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_guest_sees_the_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertViewIs('landing');
    }

    public function test_landing_page_carries_the_product_name_and_the_offer(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('فایلیار')
            ->assertSee('یک قیمت، برای کل آژانس')
            ->assertSee('هزار تومان / ماه');
    }

    public function test_landing_page_does_not_promise_features_that_do_not_exist(): void
    {
        // صداقت شرط پذیرش بود: قرارداد، گزارش مالی و گزارش عملکرد ساخته نشده‌اند
        // و صفحه باید همین را بگوید، نه اینکه آن‌ها را در فهرست امکانات جا بزند.
        $text = $this->normalizedLandingText();

        $this->assertStringContainsString('قرارداد و مبایعه‌نامه', $text);
        $this->assertStringContainsString('هنوز ساخته نشده‌اند', $text);
    }

    /**
     * متن صفحه با فاصله‌های یکدست، تا شکستن خط بلید آزمون را نشکند.
     */
    private function normalizedLandingText(): string
    {
        $html = $this->get('/')->assertOk()->getContent();

        return trim((string) preg_replace('/\s+/u', ' ', strip_tags($html)));
    }

    public function test_landing_page_links_to_the_login_page_not_a_signup_form(): void
    {
        // مسیر ثبت‌نام عمومی وجود ندارد؛ حساب را مدیر می‌سازد. پس فراخوان
        // باید به ورود یا ایمیل برود، نه به یک فرم ثبت‌نام خیالی.
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString(route('login'), $html);
        $this->assertStringContainsString('mailto:hello@failyar.ir', $html);
        $this->assertStringNotContainsString('/register', $html);
    }

    public function test_landing_page_uses_versioned_assets(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/css\/app\.css\?v=\d+/', $html);
        $this->assertMatchesRegularExpression('/images\/landing\/dashboard\.webp\?v=\d+/', $html);
    }

    public function test_landing_page_shows_the_real_panel_screenshots(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        foreach (['dashboard', 'properties', 'matching', 'customers'] as $shot) {
            $this->assertStringContainsString("images/landing/{$shot}.webp", $html);
        }
    }

    public function test_authenticated_user_is_sent_to_the_dashboard(): void
    {
        $user = $this->createUser($this->createAgency(), ['role' => User::ROLE_MANAGER]);

        $this->actingAs($user)
            ->get('/')
            ->assertRedirect('/dashboard');
    }

    public function test_landing_page_is_in_persian_and_right_to_left(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('lang="fa"', $html);
        $this->assertStringContainsString('dir="rtl"', $html);
    }
}
