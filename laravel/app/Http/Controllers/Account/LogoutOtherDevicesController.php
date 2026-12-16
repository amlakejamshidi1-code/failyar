<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\LogoutOtherDevicesRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * بیرون‌کردن همهٔ دستگاه‌ها از حساب کاربر.
 *
 * دو چیز را با هم باطل می‌کند، چون هر کدام یک راه ورود جدا هستند:
 *   1. کوکی «مرا به خاطر بسپار» — با چرخاندن `remember_token` بی‌اثر می‌شود.
 *   2. نشست‌های باز دیگر — با حذف ردیف‌های همان کاربر از جدول `sessions`.
 *
 * بدون حذف ردیف‌ها، کاربری که کوکی remember ندارد ولی نشست باز دارد
 * (مثلاً روی گوشی) بیرون نمی‌افتاد و دکمه نصفه کار می‌کرد.
 */
class LogoutOtherDevicesController extends Controller
{
    public function __invoke(LogoutOtherDevicesRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // چرخاندن توکن: هر کوکی remember روی هر دستگاهی بی‌اثر می‌شود.
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        $this->deleteOtherSessions($user);

        // نشست فعلی هم بسته می‌شود؛ کاربر باید با رمز تازه وارد شود.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'همهٔ دستگاه‌ها از حساب شما خارج شدند. دوباره وارد شوید.');
    }

    /**
     * حذف نشست‌های باز کاربر.
     *
     * سنجه وجود جدول است، نه نام درایور: اگر درایور file باشد جدولی نیست و
     * این متد بی‌اثر برمی‌گردد، ولی اگر جدول باشد (database یا تست) ردیف‌ها
     * واقعاً حذف می‌شوند. گارد روی نام درایور، حذف را در تست هم خاموش می‌کرد
     * و رفتار واقعی هیچ‌وقت آزمون نمی‌شد.
     */
    private function deleteOtherSessions(User $user): void
    {
        $table = (string) config('session.table', 'sessions');
        $connection = DB::connection(config('session.connection'));

        if (! $connection->getSchemaBuilder()->hasTable($table)) {
            return;
        }

        $connection->table($table)
            ->where('user_id', $user->getKey())
            ->delete();
    }
}
