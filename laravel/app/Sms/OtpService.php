<?php

namespace App\Sms;

use App\Models\OtpCode;
use Illuminate\Support\Facades\Hash;

/**
 * ساخت و تأیید کد یکبارمصرف پیامکی.
 *
 * سه چیز اینجا قفل می‌شود و هیچ‌کدام جای دیگری نیست:
 * ۱. کد خام هرگز در دیتابیس نمی‌نشیند؛ فقط هش.
 * ۲. سقف‌ها (شماره، IP، روز) از `config/sms.php` خوانده و روی ردیف‌های
 *    دیتابیس شمرده می‌شوند، نه در حافظه — با ری‌استارت پردازه صفر نمی‌شوند.
 * ۳. فقط آخرین کد هر شماره معتبر است؛ ارسال تازه، کدهای قبلی را باطل می‌کند.
 *
 * سرویس عمداً کاربر را نمی‌شناسد: وجود یا نبود شماره تصمیم کنترلر است،
 * تا پیام یکسان برای شمارهٔ موجود و ناموجود بماند.
 */
final class OtpService
{
    public function __construct(private readonly SmsManager $manager) {}

    public function isEnabled(): bool
    {
        return (bool) config('sms.otp_enabled');
    }

    /**
     * گارد ورود با کد: تا وقتی `SMS_OTP_ENABLED` روشن نشده، هیچ کدی ساخته
     * و هیچ پیامکی خریده نمی‌شود — حتی اگر کسی روت را مستقیم صدا بزند.
     *
     * @throws OtpException
     */
    public function assertEnabledOrFail(): void
    {
        if (! $this->isEnabled()) {
            throw OtpException::disabled();
        }
    }

    /**
     * ساخت کد و فرستادنش.
     *
     * @param  bool  $deliver  اگر false باشد، کد ساخته و ثبت می‌شود ولی پیامکی
     *                         نمی‌رود؛ برای شمارهٔ ناموجود، تا رفتار و سقف‌ها
     *                         دقیقاً مثل شمارهٔ موجود باشد و فهرست کاربران لو نرود.
     *
     * @throws OtpException|SmsException
     */
    public function send(string $phone, string $purpose = OtpCode::PURPOSE_LOGIN, ?string $ip = null, bool $deliver = true): void
    {
        $this->assertWithinLimits($phone, $ip);

        $code = self::randomCode();

        if ($deliver) {
            // اول ارسال، بعد ثبت: اگر پیامک نرفت، کدی که کاربر ندارد در
            // دیتابیس نمی‌ماند و سقف هم بی‌دلیل مصرف نمی‌شود.
            $this->manager->driver()->sendVerificationCode($phone, $code);
        }

        $this->invalidateActiveCodes($phone, $purpose);

        $record = new OtpCode([
            'phone' => $phone,
            'purpose' => $purpose,
            'attempts' => 0,
            'expires_at' => now()->addSeconds(self::ttl()),
            'ip' => $ip,
        ]);

        // code_hash در Fillable نیست؛ از ورودی کاربر پر نمی‌شود.
        $record->code_hash = Hash::make($code);
        $record->save();
    }

    /**
     * @throws OtpException
     */
    public function assertWithinLimits(string $phone, ?string $ip): void
    {
        $limits = self::limits();
        $windowStart = now()->subMinutes($limits['window_minutes']);

        $perPhone = OtpCode::query()
            ->where('phone', $phone)
            ->where('created_at', '>=', $windowStart)
            ->count();

        if ($perPhone >= $limits['per_phone_per_window']) {
            throw OtpException::perPhoneLimit($limits['window_minutes']);
        }

        if ($ip !== null && $ip !== '') {
            $perIp = OtpCode::query()
                ->where('ip', $ip)
                ->where('created_at', '>=', $windowStart)
                ->count();

            if ($perIp >= $limits['per_ip_per_window']) {
                throw OtpException::perIpLimit($limits['window_minutes']);
            }
        }

        $today = OtpCode::query()
            ->where('created_at', '>=', now()->startOfDay())
            ->count();

        if ($today >= $limits['daily_total']) {
            throw OtpException::dailyLimit();
        }
    }

    /**
     * تأیید کد. در هر شکست، یک تلاش از سهم کد کم می‌شود.
     *
     * کد درست همان لحظه مصرف می‌شود؛ استفادهٔ دوباره ممکن نیست.
     */
    public function verify(string $phone, string $code, string $purpose = OtpCode::PURPOSE_LOGIN): bool
    {
        $limit = self::limits()['code_attempts'];

        $record = OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('id')
            ->first();

        if ($record === null || $record->isExpired() || $record->attempts >= $limit) {
            // هش ساختگی تا زمان پاسخ برای شمارهٔ بدون کد هم اندازهٔ شمارهٔ
            // دارای کد باشد؛ وگرنه اختلاف چند ده میلی‌ثانیه‌ای bcrypt، خودش
            // یک راه فهمیدن «این شماره در سامانه هست یا نه» می‌شد.
            Hash::check($code, self::dummyHash());

            return false;
        }

        if (! Hash::check($code, (string) $record->code_hash)) {
            $record->attempts = $record->attempts + 1;

            // آخرین تلاش غلط، خود کد را می‌سوزاند؛ وگرنه پنجرهٔ حدس تا
            // انقضا باز می‌ماند.
            if ($record->attempts >= $limit) {
                $record->consumed_at = now();
            }

            $record->save();

            return false;
        }

        $record->consumed_at = now();
        $record->save();

        return true;
    }

    private function invalidateActiveCodes(string $phone, string $purpose): void
    {
        OtpCode::query()
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    /**
     * @return array{code_ttl_seconds: int, code_attempts: int, per_phone_per_window: int, per_ip_per_window: int, window_minutes: int, daily_total: int}
     */
    private static function limits(): array
    {
        /** @var array<string, int> $limits */
        $limits = config('sms.limits');

        return [
            'code_ttl_seconds' => (int) $limits['code_ttl_seconds'],
            'code_attempts' => (int) $limits['code_attempts'],
            'per_phone_per_window' => (int) $limits['per_phone_per_window'],
            'per_ip_per_window' => (int) $limits['per_ip_per_window'],
            'window_minutes' => (int) $limits['window_minutes'],
            'daily_total' => (int) $limits['daily_total'],
        ];
    }

    private static function ttl(): int
    {
        return self::limits()['code_ttl_seconds'];
    }

    /** کد شش‌رقمی با صفر ابتدایی حفظ‌شده. */
    public static function randomCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    /**
     * هش ثابت و بی‌مصرف، فقط برای هم‌اندازه‌کردن زمان پاسخ. یک بار در طول
     * پردازه ساخته می‌شود؛ خودش هرگز با هیچ کدی مطابقت ندارد.
     */
    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(self::randomCode());
    }
}
