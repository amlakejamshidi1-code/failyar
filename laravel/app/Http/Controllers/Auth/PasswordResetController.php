<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OtpSendRequest;
use App\Http\Requests\Auth\OtpVerifyRequest;
use App\Http\Requests\Auth\PasswordResetRequest;
use App\Models\OtpCode;
use App\Models\User;
use App\Sms\OtpException;
use App\Sms\OtpService;
use App\Sms\SmsException;
use App\Support\UserSessions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * بازیابی رمز عبور با کد پیامکی — فاز C تسک ۱۶.
 *
 * چرا پیامک و نه ایمیل: `MAIL_MAILER=log` است و ایمیل عملاً جایی نمی‌رسد.
 *
 * چرا نشست کوتاه و نه توکن در URL: لینک توکن‌دار در تاریخچهٔ مرورگر، لاگ
 * پروکسی و پیام‌های فورواردشده می‌ماند. اینجا کاربر کد را در همان نشست
 * تأیید می‌کند و ۱۰ دقیقه فرصت دارد رمز تازه بگذارد.
 *
 * چرا کد ورود نمی‌تواند رمز را عوض کند: کد با `purpose=password_reset`
 * ساخته و فقط با همان هدف سنجیده می‌شود؛ کد ورود (`purpose=login`) در این
 * مسیر معتبر نیست.
 */
class PasswordResetController extends Controller
{
    /** پیام یکسان برای شمارهٔ موجود و ناموجود. */
    public const GENERIC_SENT_MESSAGE = 'اگر این شماره در سامانه باشد، کد بازیابی رمز پیامک شد.';

    /** پیام وقتی نشست بازیابی وجود ندارد یا منقضی‌شده است. */
    public const NOT_VERIFIED_MESSAGE = 'برای تغییر رمز، اول کد پیامکی را تأیید کنید.';

    /**
     * تأخیر ساختگی (میلی‌ثانیه) برای شمارهٔ ناموجود؛ هم‌اندازه با تأخیر شبکهٔ
     * مسیر ارسال واقعی تا زمان پاسخ برای شمارهٔ موجود و ناموجود یکسان باشد.
     */
    public const DUMMY_SEND_DELAY_MS = 200;

    public function __construct(private readonly OtpService $otp) {}

    public function showRequestForm(Request $request): View
    {
        return view('auth.forgot-password', [
            'phone' => $request->session()->get('password_reset_phone'),
        ]);
    }

    public function sendCode(OtpSendRequest $request): RedirectResponse
    {
        /** @var string $phone */
        $phone = $request->validated('phone');

        // هر درخواست کد تازه، تأیید قبلی را باطل می‌کند. نشانهٔ تأیید فقط به
        // شماره‌ای تعلق دارد که کدش سنجیده شد؛ اگر اینجا پاک نشود، کاربری که
        // کد شمارهٔ خودش را تأیید کرده می‌تواند شمارهٔ دیگری را در همین نشست
        // بزند و رمز آن حساب را عوض کند.
        $this->forgetVerification($request);

        $user = $this->activeUser($phone);

        try {
            $this->otp->assertEnabledOrFail();
            if ($user === null) {
                // شمارهٔ ناموجود: ارسال واقعی انجام نمی‌شود، اما زمان پاسخ باید
                // با شمارهٔ موجود یکی باشد (بستن کانال زمان پاسخ، یافتهٔ F2).
                Sleep::for(self::DUMMY_SEND_DELAY_MS)->milliseconds();
            }
            $this->otp->send(
                phone: $phone,
                purpose: OtpCode::PURPOSE_PASSWORD_RESET,
                ip: $request->ip(),
                deliver: $user !== null,
            );
        } catch (OtpException $exception) {
            return back()->withErrors(['phone' => $exception->getMessage()])->withInput();
        } catch (SmsException $exception) {
            // شکست ارائه‌دهنده هم با پیام یکسان جواب می‌گیرد؛ وگرنه «ارسال
            // نشد» برای شمارهٔ واقعی، خودش یک راه تشخیص می‌شد.
            Log::warning('ارسال کد بازیابی رمز ناموفق بود.', ['error' => $exception->getMessage()]);
        }

        // در نشست می‌ماند (نه flash) تا اگر کاربر کد را غلط زد و فرم دوباره
        // رندر شد، فیلد کد ناپدید نشود.
        $request->session()->put('password_reset_phone', $phone);

        return redirect()
            ->route('password.request')
            ->with('status', self::GENERIC_SENT_MESSAGE);
    }

    public function verify(OtpVerifyRequest $request): RedirectResponse
    {
        /** @var string $phone */
        $phone = $request->validated('phone');
        /** @var string $code */
        $code = $request->validated('code');

        try {
            $this->otp->assertEnabledOrFail();
        } catch (OtpException $exception) {
            return back()->withErrors(['code' => $exception->getMessage()])->withInput();
        }

        $user = $this->activeUser($phone);

        // حتی برای شمارهٔ ناموجود کد سنجیده می‌شود تا زمان پاسخ و شمارش
        // تلاش‌ها تفاوتی لو ندهد.
        $verified = $this->otp->verify($phone, $code, OtpCode::PURPOSE_PASSWORD_RESET);

        if (! $verified || $user === null) {
            throw ValidationException::withMessages([
                'code' => 'کد نادرست یا منقضی‌شده است. دوباره درخواست کد کنید.',
            ]);
        }

        // شناسهٔ نشست عوض می‌شود تا نشستِ پیش از تأیید، نشستِ تأییدشده نشود.
        $request->session()->regenerate();

        $request->session()->put([
            'password_reset_phone' => $phone,
            'password_reset_verified_phone' => $phone,
            'password_reset_verified_at' => now()->getTimestamp(),
        ]);

        return redirect()->route('password.reset');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        if (! $this->hasVerifiedSession($request)) {
            return redirect()
                ->route('password.request')
                ->withErrors(['phone' => self::NOT_VERIFIED_MESSAGE]);
        }

        return view('auth.reset-password', [
            'phone' => (string) $request->session()->get('password_reset_phone'),
        ]);
    }

    public function reset(PasswordResetRequest $request): RedirectResponse
    {
        if (! $this->hasVerifiedSession($request)) {
            return redirect()
                ->route('password.request')
                ->withErrors(['phone' => self::NOT_VERIFIED_MESSAGE]);
        }

        $phone = (string) $request->session()->get('password_reset_phone');
        $user = $this->activeUser($phone);

        // ممکن است کاربر در فاصلهٔ بین تأیید کد و ثبت رمز غیرفعال‌شده باشد.
        if ($user === null) {
            return redirect()
                ->route('password.request')
                ->withErrors(['phone' => self::NOT_VERIFIED_MESSAGE]);
        }

        // cast «hashed» روی مدل خودش رمز را هش می‌کند.
        $user->password = (string) $request->validated('password');
        // چرخاندن توکن remember: هر دستگاهی که با «مرا به خاطر بسپار» باز
        // مانده، بعد از تغییر رمز بیرون می‌ماند.
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        UserSessions::forgetFor($user);

        // نشست فعلی هم بسته می‌شود؛ کاربر با رمز تازه وارد می‌شود.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'رمز عبور عوض شد. با رمز تازه وارد شوید.');
    }

    /**
     * آیا این نشست کد را برای همین شماره تأیید کرده و هنوز در پنجرهٔ ۱۰
     * دقیقه‌ای است؟
     *
     * شمارهٔ تأییدشده جدا نگه داشته می‌شود: درخواست کد تازه `password_reset_phone`
     * را عوض می‌کند ولی تأیید فقط برای شماره‌ای است که کدش واقعاً سنجیده شد.
     * بدون این مقایسه، تأیید یک شماره به شمارهٔ دیگری در همان نشست می‌چسبید.
     */
    private function hasVerifiedSession(Request $request): bool
    {
        $verifiedAt = $request->session()->get('password_reset_verified_at');
        $phone = $request->session()->get('password_reset_phone');
        $verifiedPhone = $request->session()->get('password_reset_verified_phone');

        if (! is_int($verifiedAt) || ! is_string($phone) || $phone === '') {
            return false;
        }

        if (! is_string($verifiedPhone) || ! hash_equals($verifiedPhone, $phone)) {
            return false;
        }

        $ttl = (int) config('auth.password_reset_verified_minutes', 10) * 60;

        return now()->getTimestamp() - $verifiedAt <= $ttl;
    }

    /**
     * باطل‌کردن تأیید پیشین در این نشست. هر درخواست کد تازه (موفق یا ناموفق)
     * این را صدا می‌زند تا تأیید یک شماره به شمارهٔ دیگر نچسبد.
     */
    private function forgetVerification(Request $request): void
    {
        $request->session()->forget([
            'password_reset_verified_phone',
            'password_reset_verified_at',
        ]);
    }

    /**
     * کاربری که اجازهٔ بازیابی دارد؛ غیرفعال‌ها و آژانس غیرفعال مثل شمارهٔ
     * ناموجود رفتار می‌کنند.
     */
    private function activeUser(string $phone): ?User
    {
        $user = User::query()->where('phone', $phone)->first();

        if ($user === null || ! $user->isActive() || ! $user->agency?->isActive()) {
            return null;
        }

        return $user;
    }
}
