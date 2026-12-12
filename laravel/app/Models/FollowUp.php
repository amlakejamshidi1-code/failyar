<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use App\Support\FollowUpOptions;
use Database\Factories\FollowUpFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * پیگیری آژانس: تماس، پیام، جلسه یا یادداشت.
 *
 * agency_id، assigned_user_id و completed_at فقط سمت سرور تعیین می‌شوند
 * و در Fillable نیستند.
 */
#[Fillable([
    'customer_id',
    'demand_id',
    'property_id',
    'type',
    'due_at',
    'result',
])]
class FollowUp extends Model
{
    /** @use HasFactory<FollowUpFactory> */
    use BelongsToAgency, HasFactory;

    public const TYPE_CALL = 'call';

    public const TYPE_MESSAGE = 'message';

    public const TYPE_MEETING = 'meeting';

    public const TYPE_NOTE = 'note';

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * @return BelongsTo<Demand, $this>
     */
    public function demand(): BelongsTo
    {
        return $this->belongsTo(Demand::class, 'demand_id');
    }

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * @param  Builder<FollowUp>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull($query->getModel()->qualifyColumn('completed_at'));
    }

    /**
     * @param  Builder<FollowUp>  $query
     */
    public function scopeCompleted(Builder $query): void
    {
        $query->whereNotNull($query->getModel()->qualifyColumn('completed_at'));
    }

    /**
     * رکوردهای قابل مشاهده برای کاربر: مشاور بدون دسترسی آژانسی فقط پیگیری‌های خودش.
     *
     * @param  Builder<FollowUp>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->hasAgencyWideAccess()) {
            $query->where($query->getModel()->qualifyColumn('assigned_user_id'), $user->id);
        }
    }

    /**
     * Binding مسیر فقط رکوردهای قابل مشاهدهٔ کاربر را برمی‌گرداند؛ بقیه ۴۰۴ می‌گیرند.
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $query = $query->visibleTo($user);
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function typeLabel(): string
    {
        return FollowUpOptions::typeLabel($this->type);
    }

    /**
     * برچسب کوتاه موضوع پیگیری: نام مشتری، عنوان ملک یا «پیگیری عمومی».
     */
    public function subjectLabel(): string
    {
        $customer = $this->customer?->name;
        $property = $this->property?->title;

        if ($customer !== null && $property !== null) {
            return $customer.' — '.$property;
        }

        return $customer ?? $property ?? 'پیگیری عمومی';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'demand_id' => 'integer',
            'property_id' => 'integer',
            'assigned_user_id' => 'integer',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
