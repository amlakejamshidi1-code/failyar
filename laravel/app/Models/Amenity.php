<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Database\Factories\AmenityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * امکانات ملک (ویژگی‌های فیزیکی: آسانسور، پارکینگ، بالکن، …).
 *
 * agency_id فقط سمت سرور تعیین می‌شود و در Fillable نیست.
 */
#[Fillable(['name', 'slug', 'group', 'sort_order', 'is_active'])]
class Amenity extends Model
{
    /** @use HasFactory<AmenityFactory> */
    use BelongsToAgency, HasFactory;

    /**
     * گروه‌های پیش‌فرض امکانات (ثابت در AmenityGroups).
     */
    public const GROUP_GENERAL = 'general';

    public const GROUP_SECURITY = 'security';

    public const GROUP_COMFORT = 'comfort';

    public const GROUP_UTILITY = 'utility';

    public const GROUP_OTHER = 'other';

    /**
     * @return BelongsTo<Agency, $this>
     */
    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    /**
     * @return BelongsToMany<Property, $this>
     */
    public function properties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_amenity');
    }

    /**
     * @return BelongsToMany<Customer, $this>
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_amenity');
    }

    /**
     * @return BelongsToMany<Demand, $this>
     */
    public function demands(): BelongsToMany
    {
        return $this->belongsToMany(Demand::class, 'demand_amenity');
    }

    /**
     * @param  Builder<Amenity>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($query->getModel()->qualifyColumn('is_active'), true);
    }

    /**
     * @param  Builder<Amenity>  $query
     */
    public function scopeByGroup(Builder $query, string $group): void
    {
        $query->where($query->getModel()->qualifyColumn('group'), $group);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
