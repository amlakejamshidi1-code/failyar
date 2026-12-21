<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/**
 * مشتری آژانس.
 *
 * agency_id و assigned_user_id فقط سمت سرور تعیین می‌شوند و در Fillable نیستند.
 */
#[Fillable([
    'name',
    'phone',
    'type',
    'notes',
])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToAgency, HasFactory, SoftDeletes;

    public const TYPE_OWNER = 'owner';

    public const TYPE_BUYER = 'buyer';

    public const TYPE_BOTH = 'both';

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'owner_customer_id');
    }

    /**
     * @return HasMany<Demand, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'customer_id')->latest('due_at');
    }

    public function demands(): HasMany
    {
        return $this->hasMany(Demand::class, 'customer_id');
    }

    /**
     * @return BelongsToMany<Amenity, $this>
     */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'customer_amenity');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'customer_tag');
    }

    /**
     * @param  Builder<Customer>  $query
     */
    public function scopeWithAmenities(Builder $query): void
    {
        $query->with(['amenities' => function ($q) {
            $q->active()->orderBy('sort_order')->orderBy('name');
        }]);
    }

    /**
     * @param  Builder<Customer>  $query
     */
    public function scopeWithTags(Builder $query): void
    {
        $query->with(['tags' => function ($q) {
            $q->active()->orderBy('sort_order')->orderBy('name');
        }]);
    }

    /**
     * رکوردی که این مشتری در آن ادغام شده است (تصمیم ۵۵).
     *
     * @return BelongsTo<Customer, $this>
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'merged_into_id')->withTrashed();
    }

    /**
     * رکوردهای بازنده‌ای که در این مشتری ادغام شده‌اند.
     *
     * @return HasMany<Customer, $this>
     */
    public function mergedFrom(): HasMany
    {
        return $this->hasMany(Customer::class, 'merged_into_id')->withTrashed();
    }

    /**
     * آیا این رکورد در رکورد دیگری ادغام شده است؟
     */
    public function isMerged(): bool
    {
        return $this->merged_into_id !== null;
    }

    /**
     * @param  Builder<Customer>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull($query->getModel()->qualifyColumn('deleted_at'));
    }

    /**
     * رکوردهای قابل مشاهده برای کاربر: مشاور بدون دسترسی آژانسی فقط مشتری‌های خودش.
     *
     * @param  Builder<Customer>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->hasAgencyWideAccess()) {
            $query->where($query->getModel()->qualifyColumn('assigned_user_id'), $user->id);
        }
    }

    /**
     * Binding مسیر فقط رکوردهای قابل مشاهدهٔ کاربر را برمی‌گرداند؛ بقیه ۴۰۴ می‌گیرند
     * تا وجود دادهٔ آژانس/مشاور دیگر افشا نشود.
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $user = Auth::user();

        if ($user instanceof User) {
            $query = $query->visibleTo($user);
        }

        return parent::resolveRouteBindingQuery($query, $value, $field);
    }

    /**
     * @return array<string, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_OWNER => 'مالک',
            self::TYPE_BUYER => 'متقاضی',
            self::TYPE_BOTH => 'هر دو',
        ];
    }

    public function typeLabel(): string
    {
        return self::types()[$this->type] ?? 'نامشخص';
    }

    public function isOwner(): bool
    {
        return $this->type === self::TYPE_OWNER || $this->type === self::TYPE_BOTH;
    }

    public function isBuyer(): bool
    {
        return $this->type === self::TYPE_BUYER || $this->type === self::TYPE_BOTH;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'merged_into_id' => 'integer',
            'assigned_user_id' => 'integer',
        ];
    }
}
