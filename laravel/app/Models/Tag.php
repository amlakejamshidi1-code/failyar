<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * برچسب‌های ملک (برچسب‌های تجاری/تبلیغاتی: ویژه، فوری، مذاکره، …).
 *
 * agency_id فقط سمت سرور تعیین می‌شود و در Fillable نیست.
 */
#[Fillable(['name', 'slug', 'sort_order', 'is_active'])]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use BelongsToAgency, HasFactory;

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
        return $this->belongsToMany(Property::class, 'property_tag');
    }

    /**
     * @return BelongsToMany<Customer, $this>
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_tag');
    }

    /**
     * @return BelongsToMany<Demand, $this>
     */
    public function demands(): BelongsToMany
    {
        return $this->belongsToMany(Demand::class, 'demand_tag');
    }

    /**
     * @param  Builder<Tag>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where($query->getModel()->qualifyColumn('is_active'), true);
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
