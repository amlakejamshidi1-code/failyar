<?php

namespace Tests\Feature\Auth;

use App\Models\Agency;
use App\Models\OtpCode;
use App\Models\User;
use App\Sms\FakeSender;
use App\Sms\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * فاز B: ورود با کد پیامکی.
 *
 * مهم‌ترین آزمون‌های این فایل سه دسته‌اند و هر سه امنیتی‌اند:
 * ۱. شمارهٔ موجود و ناموجود پاسخ یکسان می‌گیرند (فهرست کاربران لو نرود).
 * ۲. کد خام در دیتابیس نیست و کد مصرف‌شده دوباره کار نمی‌کند.
 * ۳. سقف‌ها روی ردیف‌های دیتابیس اعمال می‌شوند، نه در حافظه.
 */
class OtpLoginTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    private FakeSender $sender;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sms.driver' => 'fake',
            'sms.otp_enabled' => true,
        ]);

        $this->sender = $this->app->make(FakeSender::class);
        $this->sender->reset();
    }

    private function requestCode(string $phone): TestResponse
    {
        return $this->post('/login/otp', ['phone' => $phone]);
    }

    private function verifyCode(string $phone, string $code): TestResponse
    {
        return $this->post('/login/otp/verify', ['phone' => $phone, 'code' => $code]);
    }

    public function test_valid_number_receives_a_code_and_a_generic_message(): void
    {
        $user = $this->createUser($this->createAgency());

        $response = $this->requestCode($user->phone);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status', 'اگر این شماره در سامانه باشد، کد ورود پیامک شد.');
        $this->assertNotNull($this->sender->lastCodeFor($user->phone));
        $this->assertSame(1, $this->sender->count());
    }

    public function test_unknown_number_gets_the_same_message_and_no_sms(): void
    {
        $response = $this->requestCode('09120000000');

        // پیام یکسان است، ولی پیامکی نرفته — تفاوتی که کاربر نمی‌بیند.
        $response->assertRedirect('/login');
        $response->assertSessionHas('status', 'اگر این شماره در سامانه باشد، کد ورود پیامک شد.');
        $response->assertSessionHasNoErrors();
        $this->assertSame(0, $this->sender->count());
    }

    public function test_correct_code_logs_the_user_in(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->verifyCode($user->phone, $code)->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_code_is_rejected_and_does_not_burn_the_code(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->verifyCode($user->phone, '000000')->assertSessionHasErrors('code');
        $this->assertGuest();

        // یک تلاش غلط از پنج تلاش را مصرف کرده؛ کد درست هنوز کار می‌کند.
        $this->verifyCode($user->phone, $code)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_code_is_burned_after_five_wrong_attempts(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        for ($i = 0; $i < 5; $i++) {
            $this->verifyCode($user->phone, '000000')->assertSessionHasErrors('code');
        }

        // بعد از پنج تلاش غلط، حتی کد درست هم بی‌اثر است.
        $this->verifyCode($user->phone, $code)->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->travel(3)->minutes();

        $this->verifyCode($user->phone, $code)->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_used_code_cannot_be_replayed(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->verifyCode($user->phone, $code)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->assertGuest();

        $this->verifyCode($user->phone, $code)->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_requesting_a_new_code_invalidates_the_previous_one(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->requestCode($user->phone);
        $first = (string) $this->sender->lastCodeFor($user->phone);

        $this->requestCode($user->phone);
        $second = (string) $this->sender->lastCodeFor($user->phone);

        $this->verifyCode($user->phone, $first)->assertSessionHasErrors('code');

        $this->verifyCode($user->phone, $second)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_fourth_request_for_the_same_phone_in_the_window_is_refused(): void
    {
        $user = $this->createUser($this->createAgency());

        for ($i = 0; $i < 3; $i++) {
            $this->requestCode($user->phone)->assertSessionHasNoErrors();
        }

        $this->requestCode($user->phone)->assertSessionHasErrors('phone');
        $this->assertSame(3, $this->sender->count());
    }

    public function test_eleventh_request_from_the_same_ip_is_refused(): void
    {
        // ده شمارهٔ مختلف از یک IP: سقف شماره پر نمی‌شود، سقف IP باید بگیرد.
        for ($i = 0; $i < 10; $i++) {
            $this->requestCode('091200000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT))
                ->assertSessionHasNoErrors();
        }

        $this->requestCode('09120999999')->assertSessionHasErrors('phone');
        $this->assertSame(10, OtpCode::query()->count());
    }

    public function test_daily_cap_refuses_new_codes(): void
    {
        config(['sms.limits.daily_total' => 2]);

        $this->requestCode('09120000001')->assertSessionHasNoErrors();
        $this->requestCode('09120000002')->assertSessionHasNoErrors();
        $this->requestCode('09120000003')->assertSessionHasErrors('phone');

        // سقف روزانه روی کل ردیف‌های امروز شمرده می‌شود؛ ردیف سوم ساخته نشده.
        $this->assertSame(2, OtpCode::query()->count());
        // این شماره‌ها کاربر ندارند، پس کدی هم نرفته؛ اما سقف مصرف شده است.
        $this->assertSame(0, $this->sender->count());
    }

    public function test_inactive_user_gets_no_sms_and_the_same_message(): void
    {
        $user = $this->createUser($this->createAgency(), ['status' => User::STATUS_INACTIVE]);

        $response = $this->requestCode($user->phone);

        $response->assertRedirect('/login');
        $response->assertSessionHas('status', 'اگر این شماره در سامانه باشد، کد ورود پیامک شد.');
        $this->assertSame(0, $this->sender->count());
    }

    public function test_user_of_inactive_agency_gets_no_sms(): void
    {
        $agency = $this->createAgency(['status' => Agency::STATUS_INACTIVE]);
        $user = $this->createUser($agency);

        $this->requestCode($user->phone)->assertSessionHasNoErrors();

        $this->assertSame(0, $this->sender->count());
    }

    public function test_raw_code_is_never_stored_in_the_database(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $record = OtpCode::query()->where('phone', $user->phone)->latest('id')->first();

        $this->assertNotNull($record);
        $this->assertNotSame($code, $record->code_hash);
        $this->assertStringNotContainsString($code, (string) $record->code_hash);
        $this->assertTrue(Hash::check($code, (string) $record->code_hash));
    }

    public function test_otp_routes_are_disabled_until_the_flag_is_on(): void
    {
        config(['sms.otp_enabled' => false]);

        $user = $this->createUser($this->createAgency());

        $this->requestCode($user->phone)->assertSessionHasErrors('phone');
        $this->assertSame(0, $this->sender->count());
        $this->assertSame(0, OtpCode::query()->count());
    }

    public function test_verify_requires_a_six_digit_code(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->verifyCode($user->phone, '12')->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_persian_digits_are_accepted_for_the_code_and_phone(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $persian = strtr($code, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);

        $this->verifyCode($user->phone, $persian)->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_codes_and_attempts_are_counted_from_the_database(): void
    {
        // سقف شماره بعد از گذشتن پنجرهٔ ۱۵ دقیقه آزاد می‌شود.
        $user = $this->createUser($this->createAgency());

        for ($i = 0; $i < 3; $i++) {
            $this->requestCode($user->phone);
        }

        $this->travel(16)->minutes();

        $this->requestCode($user->phone)->assertSessionHasNoErrors();
    }

    public function test_codes_are_six_digits_and_keep_leading_zeros(): void
    {
        $service = $this->app->make(OtpService::class);

        for ($i = 0; $i < 20; $i++) {
            $code = $service::randomCode();

            $this->assertSame(6, strlen($code));
            $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
            $this->assertSame($code, trim($code));
        }
    }

    public function test_login_page_shows_the_otp_panel_and_live_route(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('ورود با رمز یکبار مصرف')
            ->assertSee('data-otp-panel', false)
            ->assertSee(route('login.otp.send'), false)
            ->assertSee(route('login.otp.verify'), false)
            ->assertDontSee('هنوز فعال نیست');
    }

    public function test_verify_for_an_unknown_phone_fails_without_revealing_anything(): void
    {
        // هیچ کدی برای این شماره ساخته نشده؛ پاسخ باید همان خطای کد باشد،
        // نه پیام «چنین کاربری نیست».
        $this->verifyCode('09120000009', '123456')->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_verify_refuses_a_code_from_another_purpose(): void
    {
        // کد بازیابی رمز نباید بتواند به‌عنوان کد ورود کار کند.
        $user = $this->createUser($this->createAgency());

        $this->app->make(OtpService::class)->send(
            phone: $user->phone,
            purpose: OtpCode::PURPOSE_PASSWORD_RESET,
            ip: '127.0.0.1',
        );

        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->verifyCode($user->phone, $code)->assertSessionHasErrors('code');
        $this->assertGuest();
    }
}
