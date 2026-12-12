<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * اتصال دستی یک ملک به یک تقاضا.
 *
 * این جدول فقط رکورد اتصال را نگه می‌دارد؛ وضعیت مطابق/ناسازگار محاسبه‌شده
 * ذخیره نمی‌شود تا با تغییر داده‌ها کهنه نشود.
 */
class DemandPropertyMatch extends Model
{
    use BelongsToAgency;

    protected $fillable = [
        'property_id',
        'demand_id',
        'agency_id',
        'connected_by_user_id',
    ];

    protected $table = 'demand_property_match';

    /** فقط created_at ثبت می‌شود. */
    public const UPDATED_AT = null;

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
    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by_user_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
