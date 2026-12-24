<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use App\Support\DemandOptions;
use Database\Factories\DemandFactory;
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
 * تقاضای مشتری (درخواست خرید یا رهن و اجاره).
 *
 * agency_id و assigned_user_id فقط سمت سرور تعیین می‌شوند و در Fillable نیستند.
 */
#[Fillable([
    'customer_id',
    'listing_section',
    'deal_type',
    'property_type',
    'min_price',
    'max_price',
    'min_rent',
    'max_rent',
    'min_area_sqm',
    'max_area_sqm',
    'area_name',
    'notes',
    'status',
    'close_reason',
    'close_note',
])]
class Demand extends Model
{
    /** @use HasFactory<DemandFactory> */
    use BelongsToAgency, HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CLOSED = 'closed';

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * @return HasMany<DemandPropertyMatch, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'demand_id')->latest('due_at');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(DemandPropertyMatch::class, 'demand_id');
    }

    /**
     * @return BelongsToMany<Amenity, $this>
     */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'demand_amenity');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'demand_tag');
    }

    /**
     * @param  Builder<Demand>  $query
     */
    public function scopeWithAmenities(Builder $query): void
    {
        $query->with(['amenities' => function ($q) {
            $q->active()->orderBy('sort_order')->orderBy('name');
        }]);
    }

    /**
     * @param  Builder<Demand>  $query
     */
    public function scopeWithTags(Builder $query): void
    {
        $query->with(['tags' => function ($q) {
            $q->active()->orderBy('sort_order')->orderBy('name');
        }]);
    }

    /**
     * @return BelongsToMany<Property, $this>
     */
    public function matchedProperties(): BelongsToMany
    {
        return $this->belongsToMany(
            Property::class,
            'demand_property_match',
            'demand_id',
            'property_id'
        )->withPivot(['connected_by_user_id', 'created_at']);
    }

    /**
     * @param  Builder<Demand>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($query->getModel()->qualifyColumn('status'), self::STATUS_ACTIVE);
    }

    /**
     * رکوردهای قابل مشاهده برای کاربر: مشاور بدون دسترسی آژانسی فقط تقاضاهای خودش.
     *
     * @param  Builder<Demand>  $query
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

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function isForSale(): bool
    {
        return $this->deal_type === Property::DEAL_SALE;
    }

    public function statusLabel(): string
    {
        return DemandOptions::statusLabel($this->status);
    }

    public function closeReasonLabel(): string
    {
        return DemandOptions::closeReasonLabel($this->close_reason);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_price' => 'integer',
            'max_price' => 'integer',
            'min_rent' => 'integer',
            'max_rent' => 'integer',
            'min_area_sqm' => 'decimal:2',
            'max_area_sqm' => 'decimal:2',
            'assigned_user_id' => 'integer',
        ];
    }
}
