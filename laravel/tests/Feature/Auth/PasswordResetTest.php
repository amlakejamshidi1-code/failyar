<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\PasswordResetController;
use App\Models\Agency;
use App\Models\OtpCode;
use App\Models\User;
use App\Sms\FakeSender;
use App\Sms\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/**
 * فاز C: بازیابی رمز عبور با کد پیامکی.
 *
 * سه چیزی که این فایل قفل می‌کند:
 * ۱. کد ورود (`purpose=login`) در مسیر بازیابی کار نمی‌کند و برعکس.
 * ۲. بدون تأیید کد، صفحهٔ رمز تازه و ثبت رمز باز نمی‌شوند.
 * ۳. بعد از ثبت رمز، رمز تازه کار می‌کند و دستگاه‌های باز بیرون می‌افتند.
 */
class PasswordResetTest extends TestCase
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
        return $this->post('/forgot-password', ['phone' => $phone]);
    }

    private function verifyCode(string $phone, string $code): TestResponse
    {
        return $this->post('/forgot-password/verify', ['phone' => $phone, 'code' => $code]);
    }

    private function submitNewPassword(string $password = 'new-password-123', ?string $confirmation = null): TestResponse
    {
        return $this->post('/reset-password', [
            'password' => $password,
            'password_confirmation' => $confirmation ?? $password,
        ]);
    }

    /** جریان کامل تا نشست تأییدشده. */
    private function verifyFor(User $user): string
    {
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->verifyCode($user->phone, $code)->assertRedirect('/reset-password');

        return $code;
    }

    public function test_login_page_links_the_forgot_password_live_route(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertDontSee('href="#"', false);
    }

    public function test_forgot_password_page_renders_with_phone_field(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('بازیابی رمز عبور')
            ->assertSee('name="phone"', false)
            ->assertSee('dir="rtl"', false)
            ->assertSee('دریافت کد بازیابی');
    }

    public function test_existing_number_receives_a_code_and_a_generic_message(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->requestCode($user->phone)
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', 'اگر این شماره در سامانه باشد، کد بازیابی رمز پیامک شد.');

        $this->assertNotNull($this->sender->lastCodeFor($user->phone));
        $this->assertSame(1, $this->sender->count());

        $record = OtpCode::query()->where('phone', $user->phone)->latest('id')->first();
        $this->assertSame(OtpCode::PURPOSE_PASSWORD_RESET, $record?->purpose);
    }

    public function test_unknown_number_gets_the_same_message_and_no_sms(): void
    {
        $this->requestCode('09120000000')
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', 'اگر این شماره در سامانه باشد، کد بازیابی رمز پیامک شد.')
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $this->sender->count());
    }

    public function test_unknown_number_waits_the_delivery_delay_to_hide_its_existence(): void
    {
        // یافتهٔ F2: برای شمارهٔ ناموجود ارسال واقعی انجام نمی‌شود، پس بدون
        // تأخیر ساختگی زمان پاسخ کوتاه‌تر بود و فهرست کاربران لو می‌رفت.
        Sleep::fake();

        $this->requestCode('09120000000')
            ->assertRedirect('/forgot-password')
            ->assertSessionHasNoErrors();

        Sleep::assertSequence([
            Sleep::for(PasswordResetController::DUMMY_SEND_DELAY_MS)->milliseconds(),
        ]);
    }

    public function test_existing_number_does_not_take_the_synthetic_delay(): void
    {
        // مسیر شمارهٔ موجود خودش از مسیر ارسال می‌رود؛ نباید تأخیر ساختگی هم بخورد.
        Sleep::fake();

        $user = $this->createUser($this->createAgency());

        $this->requestCode($user->phone)->assertSessionHasNoErrors();

        Sleep::assertNeverSlept();
        $this->assertSame(1, $this->sender->count());
    }

    public function test_inactive_user_gets_no_code_and_the_same_message(): void
    {
        $user = $this->createUser($this->createAgency(), ['status' => User::STATUS_INACTIVE]);

        $this->requestCode($user->phone)
            ->assertSessionHas('status', 'اگر این شماره در سامانه باشد، کد بازیابی رمز پیامک شد.');

        $this->assertSame(0, $this->sender->count());
    }

    public function test_user_of_inactive_agency_gets_no_code(): void
    {
        $agency = $this->createAgency(['status' => Agency::STATUS_INACTIVE]);
        $user = $this->createUser($agency);

        $this->requestCode($user->phone)->assertSessionHasNoErrors();

        $this->assertSame(0, $this->sender->count());
    }

    public function test_raw_code_is_never_stored_plain(): void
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

    public function test_correct_code_opens_the_new_password_page(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->get('/reset-password')
            ->assertOk()
            ->assertSee('رمز عبور تازه')
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_correct_code_lets_the_password_be_changed(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->submitNewPassword()
            ->assertRedirect('/login')
            ->assertSessionHas('status', 'رمز عبور عوض شد. با رمز تازه وارد شوید.');

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('new-password-123', $fresh->password));
        $this->assertFalse(Hash::check($this->plainPassword, $fresh->password));

        // ورود واقعی با رمز تازه کار می‌کند و با رمز قدیم نه.
        $this->post('/login', ['phone' => $user->phone, 'password' => $this->plainPassword])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->post('/login', ['phone' => $user->phone, 'password' => 'new-password-123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($fresh);
    }

    public function test_reset_session_cannot_reach_the_new_password_page_without_verifying_a_code(): void
    {
        $user = $this->createUser($this->createAgency());

        $this->get('/reset-password')
            ->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('phone');

        $this->submitNewPassword()->assertRedirect('/forgot-password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_reset_session_cannot_post_a_password_after_only_asking_for_a_code(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);

        $this->submitNewPassword()->assertRedirect('/forgot-password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_reset_session_expires_after_ten_minutes(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->travel(11)->minutes();

        $this->get('/reset-password')->assertRedirect('/forgot-password');
        $this->submitNewPassword()->assertRedirect('/forgot-password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_reset_session_is_still_valid_before_the_window_closes(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->travel(9)->minutes();

        $this->submitNewPassword()->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_wrong_code_is_rejected_and_does_not_grant_a_reset_session(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);

        $this->verifyCode($user->phone, '000000')->assertSessionHasErrors('code');

        $this->get('/reset-password')->assertRedirect('/forgot-password');
        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_expired_code_is_rejected_for_reset(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->travel(3)->minutes();

        $this->verifyCode($user->phone, $code)->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->get('/reset-password')->assertRedirect('/forgot-password');
    }

    public function test_used_reset_code_cannot_be_replayed(): void
    {
        $user = $this->createUser($this->createAgency());
        $code = $this->verifyFor($user);

        $this->submitNewPassword()->assertRedirect('/login');

        // تلاش دوم با همان کد، حتی اگر کاربر نشست قبلی را نداشته باشد.
        $this->flushSession();
        $this->verifyCode($user->phone, $code)->assertSessionHasErrors('code');
    }

    public function test_login_code_cannot_be_used_as_a_password_reset_code(): void
    {
        // کد ورود (`purpose=login`) نباید رمز را عوض کند — وگرنه هر کسی که
        // یک بار وارد‌شده می‌تواند از راه بازیابی، رمز را بدون دانستن آن
        // عوض کند.
        $user = $this->createUser($this->createAgency());

        $this->app->make(OtpService::class)->send(
            phone: $user->phone,
            purpose: OtpCode::PURPOSE_LOGIN,
            ip: '127.0.0.1',
        );

        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->verifyCode($user->phone, $code)->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_password_reset_code_cannot_be_used_to_log_in(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $this->post('/login/otp/verify', ['phone' => $user->phone, 'code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_short_password_is_rejected_by_the_policy(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->submitNewPassword('short')->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_password_confirmation_must_match(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->submitNewPassword('new-password-123', 'something-else')
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_password_is_hashed_and_not_stored_plain(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->submitNewPassword();

        $stored = (string) $user->fresh()->password;

        $this->assertNotSame('new-password-123', $stored);
        $this->assertStringNotContainsString('new-password-123', $stored);
    }

    public function test_reset_rotates_the_remember_token_and_clears_other_sessions(): void
    {
        $user = $this->createUser($this->createAgency());
        $user->forceFill(['remember_token' => 'remember-before-reset'])->save();

        $this->verifyFor($user);
        $this->submitNewPassword()->assertRedirect('/login');

        $fresh = $user->fresh();

        $this->assertNotSame('remember-before-reset', $fresh->remember_token);
        $this->assertNotEmpty($fresh->remember_token);
        $this->assertGuest();
    }

    public function test_persian_digits_are_accepted_for_the_code(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->requestCode($user->phone);
        $code = (string) $this->sender->lastCodeFor($user->phone);

        $persian = strtr($code, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);

        $this->verifyCode($user->phone, $persian)->assertRedirect('/reset-password');
    }

    public function test_routes_are_disabled_until_the_flag_is_on(): void
    {
        config(['sms.otp_enabled' => false]);

        $user = $this->createUser($this->createAgency());

        $this->requestCode($user->phone)->assertSessionHasErrors('phone');

        $this->assertSame(0, $this->sender->count());
        $this->assertSame(0, OtpCode::query()->count());
    }

    public function test_code_limits_apply_to_reset_requests(): void
    {
        $user = $this->createUser($this->createAgency());

        for ($i = 0; $i < 3; $i++) {
            $this->requestCode($user->phone)->assertSessionHasNoErrors();
        }

        $this->requestCode($user->phone)->assertSessionHasErrors('phone');
        $this->assertSame(3, $this->sender->count());
    }

    public function test_verified_code_for_one_phone_cannot_reset_another_phone(): void
    {
        // سناریوی حمله: مهاجم کد شمارهٔ خودش را تأیید می‌کند، بعد در همان
        // نشست شمارهٔ قربانی را در فرم «دریافت کد» می‌زند و رمز تازه می‌گذارد.
        $agencyA = $this->createAgency();
        $attacker = $this->createUser($agencyA, ['phone' => '09120000011']);

        $agencyB = $this->createAgency();
        $victim = $this->createUser($agencyB, ['phone' => '09120000022']);

        $code = $this->verifyFor($attacker);

        $this->requestCode($victim->phone)->assertSessionHasNoErrors();

        $this->get('/reset-password')->assertRedirect('/forgot-password');

        $this->submitNewPassword()->assertRedirect('/forgot-password');

        $this->assertTrue(Hash::check($this->plainPassword, $victim->fresh()->password));
    }

    public function test_requesting_a_new_code_clears_the_previous_verification(): void
    {
        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        // همان شماره، کد تازه: تأیید قبلی باید باطل شود تا کد تازه سنجیده شود.
        $this->requestCode($user->phone)->assertSessionHasNoErrors();

        $this->get('/reset-password')->assertRedirect('/forgot-password');
        $this->submitNewPassword()->assertRedirect('/forgot-password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_verification_window_requires_the_phone_it_was_issued_for(): void
    {
        // نشست دست‌کاری‌شده: زمان تأیید هست ولی شمارهٔ تأییدشده ندارد.
        $user = $this->createUser($this->createAgency());

        $this->withSession([
            'password_reset_phone' => $user->phone,
            'password_reset_verified_at' => now()->getTimestamp(),
        ])->get('/reset-password')->assertRedirect('/forgot-password');

        $this->withSession([
            'password_reset_phone' => $user->phone,
            'password_reset_verified_at' => now()->getTimestamp(),
        ])->post('/reset-password', [
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/forgot-password');

        $this->assertTrue(Hash::check($this->plainPassword, $user->fresh()->password));
    }

    public function test_reset_page_is_reachable_only_through_the_flow_and_posts_to_live_route(): void
    {
        $this->get('/forgot-password')
            ->assertSee('action="'.route('password.send').'"', false)
            ->assertSee('name="_token"', false);

        $user = $this->createUser($this->createAgency());
        $this->verifyFor($user);

        $this->get('/reset-password')
            ->assertSee('action="'.route('password.update').'"', false)
            ->assertSee('js/reset.js', false);
    }
}
