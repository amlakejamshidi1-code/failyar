<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * کد یکبارمصرف پیامکی.
 *
 * عمداً `BelongsToAgency` ندارد: پیش از ورود، کاربر و آژانسش هنوز معلوم
 * نیست؛ رکورد با شماره کلید می‌خورد. هش کد فقط سمت سرور ساخته می‌شود و
 * `code_hash` در Fillable نیست تا از ورودی کاربر پر نشود.
 */
#[Fillable(['phone', 'purpose', 'attempts', 'expires_at', 'consumed_at', 'ip'])]
class OtpCode extends Model
{
    /** ورود بدون رمز. */
    public const PURPOSE_LOGIN = 'login';

    /** بازیابی رمز عبور (فاز C). */
    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    /** فقط created_at ثبت می‌شود. */
    public const UPDATED_AT = null;

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
