<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * اعلان درون‌برنامه‌ای.
 *
 * هر اعلان گیرندهٔ مشخص (user_id) و آژانس (agency_id) دارد.
 * agency_id سمت سرور و از نشست کاربر تعیین می‌شود و در Fillable نیست.
 *
 * @property int $id
 * @property int $agency_id
 * @property int $user_id
 * @property string $title
 * @property string $body
 * @property string $type
 * @property string|null $link
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'title', 'body', 'type', 'link'])]
class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use BelongsToAgency, HasFactory;

    /** تطبیق ملک با تقاضا. */
    public const TYPE_MATCH = 'match';

    /** اعلان سیستمی/عمومی. */
    public const TYPE_SYSTEM = 'system';

    /**
     * برچسب فارسی نوع اعلان.
     */
    public static function typeLabel(string $type): string
    {
        return match ($type) {
            self::TYPE_MATCH => 'تطبیق',
            self::TYPE_SYSTEM => 'سیستمی',
            default => $type,
        };
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * اعلان‌های خوانده‌نشده.
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /**
     * اعلان‌های یک کاربر مشخص.
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * علامت‌گذاری به‌عنوان خوانده‌شده.
     */
    public function markAsRead(): bool
    {
        if ($this->isRead()) {
            return true;
        }

        return $this->forceFill(['read_at' => now()])->save();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }
}
