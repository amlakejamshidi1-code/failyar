<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * agency_id عمداً در Fillable نیست؛ فقط از نشست معتبر یا مقداردهی صریح سمت سرور تنظیم می‌شود.
 */
#[Fillable(['name', 'email', 'phone', 'password', 'role', 'status'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_MANAGER = 'manager';

    public const ROLE_AGENT = 'agent';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** دامنهٔ دسترسی: فقط رکوردهای خودش. */
    public const ACCESS_OWN = 'own';

    /** دامنهٔ دسترسی: همهٔ رکوردهای آژانس. */
    public const ACCESS_AGENCY = 'agency';

    /**
     * @return BelongsTo<Agency, $this>
     */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isAgent(): bool
    {
        return $this->role === self::ROLE_AGENT;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * مدیر همیشه به همهٔ رکوردهای آژانس دسترسی دارد؛ مشاور بسته به access_scope.
     */
    public function hasAgencyWideAccess(): bool
    {
        return $this->isManager() || $this->access_scope === self::ACCESS_AGENCY;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_MANAGER => 'مدیر آژانس',
            self::ROLE_AGENT => 'مشاور',
            default => 'نامشخص',
        };
    }

    /**
     * برچسب فارسی دامنهٔ دسترسی برای نمایش در فهرست کاربران.
     *
     * مدیر آژانس همیشه سراسری است، حتی اگر مقدار ستون چیز دیگری باشد.
     */
    public function accessScopeLabel(): string
    {
        if ($this->isManager()) {
            return 'دسترسی سراسری آژانس';
        }

        return $this->access_scope === self::ACCESS_AGENCY
            ? 'فراگیر آژانس'
            : 'فقط رکوردهای خود';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }
}
