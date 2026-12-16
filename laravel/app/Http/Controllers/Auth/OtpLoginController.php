<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OtpSendRequest;
use App\Http\Requests\Auth\OtpVerifyRequest;
use App\Models\OtpCode;
use App\Models\User;
use App\Sms\OtpException;
use App\Sms\OtpService;
use App\Sms\SmsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * ورود با کد یکبارمصرف پیامکی — TASK-016 فاز B.
 *
 * قاعدهٔ امنیتی اصلی: پاسخ «کد فرستادم» برای شمارهٔ موجود و ناموجود یکسان
 * است. وگرنه می‌شد با چند درخواست فهمید چه شماره‌هایی در سامانه ثبت‌اند.
 * برای همین، سقف‌ها برای شمارهٔ ناموجود هم مصرف می‌شوند: فقط پیامک نمی‌رود.
 *
 * شکست ارائه‌دهنده (SmsException) هم با همان پیام یکسان جواب می‌گیرد و
 * فقط در لاگ ثبت می‌شود؛ وگرنه «ارسال نشد» برای شمارهٔ واقعی و پیام
 * «فرستادم» برای شمارهٔ ناموجود، خودش یک راه تشخیص می‌شد.
 */
class OtpLoginController extends Controller
{
    /** پیام یکسان برای شمارهٔ موجود و ناموجود. */
    public const GENERIC_SENT_MESSAGE = 'اگر این شماره در سامانه باشد، کد ورود پیامک شد.';

    public function __construct(private readonly OtpService $otp) {}

    public function store(OtpSendRequest $request): RedirectResponse
    {
        /** @var string $phone */
        $phone = $request->validated('phone');

        $user = $this->activeUser($phone);

        try {
            $this->otp->assertEnabledOrFail();
            $this->otp->send(
                phone: $phone,
                purpose: OtpCode::PURPOSE_LOGIN,
                ip: $request->ip(),
                deliver: $user !== null,
            );
        } catch (OtpException $exception) {
            return back()->withErrors(['phone' => $exception->getMessage()])->withInput();
        } catch (SmsException $exception) {
            Log::warning('ارسال کد ورود ناموفق بود.', ['error' => $exception->getMessage()]);
        }

        return redirect()
            ->route('login')
            ->with('status', self::GENERIC_SENT_MESSAGE)
            ->with('otp_phone', $phone);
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

        // حتی وقتی کاربر نیست، کد سنجیده می‌شود تا شمارش تلاش‌ها و زمان
        // پاسخ برای شمارهٔ ناموجود تفاوتی لو ندهد.
        $verified = $this->otp->verify($phone, $code, OtpCode::PURPOSE_LOGIN);

        if (! $verified || $user === null) {
            throw ValidationException::withMessages([
                'code' => 'کد نادرست یا منقضی شده است. دوباره درخواست کد کنید.',
            ]);
        }

        Auth::guard('web')->login($user, true);

        // شناسهٔ نشست عوض می‌شود تا کوکی پیش از ورود بی‌اثر شود.
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * کاربری که اجازهٔ ورود دارد؛ غیرفعال‌ها و آژانس غیرفعال مثل شمارهٔ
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
