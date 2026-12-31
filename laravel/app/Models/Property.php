<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Database\Factories\PropertyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ملک (فایل) آژانس.
 *
 * agency_id و code فقط سمت سرور تعیین می‌شوند و در Fillable نیستند.
 */
#[Fillable([
    'title',
    'listing_section',
    'property_type',
    'deal_type',
    'area_name',
    'area_sqm',
    'rooms',
    'floor',
    'total_floors',
    'build_year',
    'sale_price',
    'deposit_amount',
    'monthly_rent',
    'address',
    'description',
    'owner_name',
    'owner_phone',
    'assigned_user_id',
])]
class Property extends Model
{
    /** @use HasFactory<PropertyFactory> */
    use BelongsToAgency, HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    public const DEAL_SALE = 'sale';

    public const DEAL_RENT = 'rent';

    /**
     * رکوردهای قابل مشاهده برای کاربر: مشاور بدون دسترسی آژانسی فقط فایل‌های خودش.
     *
     * @param  Builder<Property>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->hasAgencyWideAccess()) {
            $query->where($query->getModel()->qualifyColumn('assigned_user_id'), $user->id);
        }
    }

    /**
     * @param  Builder<Property>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($query->getModel()->qualifyColumn('status'), self::STATUS_ACTIVE);
    }

    /**
     * @param  Builder<Property>  $query
     */
    public function scopeArchived(Builder $query): void
    {
        $query->where($query->getModel()->qualifyColumn('status'), self::STATUS_ARCHIVED);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * @return HasMany<PropertyImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order');
    }

    /**
     * نخستین تصویر، که به‌عنوان کاور در فهرست نمایش داده می‌شود.
     *
     * @return HasOne<PropertyImage, $this>
     */
    public function coverImage(): HasOne
    {
        return $this->hasOne(PropertyImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Amenity, $this>
     */
    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'property_amenity');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'property_tag');
    }

    /**
     * @param  Builder<Property>  $query
     */
    public function scopeWithAmenities(Builder $query): void
    {
        $query->with(['amenities' => function ($q) {
            $q->active()->orderBy('group')->orderBy('sort_order');
        }]);
    }

    /**
     * @param  Builder<Property>  $query
     */
    public function scopeWithTags(Builder $query): void
    {
        $query->with(['tags' => function ($q) {
            $q->active()->orderBy('sort_order');
        }]);
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_ARCHIVED;
    }

    /**
     * رکوردهای اتصال دستی این ملک به تقاضاها.
     *
     * @return HasMany<DemandPropertyMatch, $this>
     */
    public function matches(): HasMany
    {
        return $this->hasMany(DemandPropertyMatch::class, 'property_id');
    }

    public function isForSale(): bool
    {
        return $this->deal_type === self::DEAL_SALE;
    }

    /**
     * مبلغ شاخص برای فهرست و داشبورد (فروش: قیمت فروش؛ رهن: ودیعه).
     */
    public function headlineAmount(): ?int
    {
        $amount = $this->isForSale() ? $this->sale_price : $this->deposit_amount;

        return $amount === null ? null : (int) $amount;
    }

    /**
     * آیا اجارهٔ معادل ذخیره‌شده برای نمایش وجود دارد؟
     */
    public function hasEquivalentRent(): bool
    {
        return $this->equivalent_rent !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_price' => 'integer',
            'deposit_amount' => 'integer',
            'monthly_rent' => 'integer',
            'equivalent_rent' => 'integer',
            'equivalent_rent_rate' => 'float',
            'area_sqm' => 'decimal:2',
            'rooms' => 'integer',
            'floor' => 'integer',
            'total_floors' => 'integer',
            'build_year' => 'integer',
            'assigned_user_id' => 'integer',
        ];
    }
}
