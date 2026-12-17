<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * بستن نشست‌های باز یک کاربر.
 *
 * چرا اینجا و نه داخل کنترلرها: دو مسیر باید یک رفتار داشته باشند —
 * «خروج از همهٔ دستگاه‌ها» و «بازیابی رمز». اگر یکی ردیف‌ها را پاک کند و
 * دیگری نکند، رمزی که عوض‌شده روی دستگاهی که کوکی remember ندارد بی‌اثر
 * نمی‌شود.
 *
 * سنجه وجود جدول است، نه نام درایور: اگر درایور file باشد جدولی نیست و
 * این متد بی‌اثر برمی‌گردد، ولی اگر جدول باشد (database یا تست) ردیف‌ها
 * واقعاً حذف می‌شوند.
 */
final class UserSessions
{
    public static function forgetFor(User $user): void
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
