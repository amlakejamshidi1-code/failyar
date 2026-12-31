<?php

namespace App\Models;

use Database\Factories\AgencyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'phone', 'address', 'status'])]
class Agency extends Model
{
    /** @use HasFactory<AgencyFactory> */
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** نرخ پیش‌فرض تبدیل ودیعه به اجارهٔ معادل (درصد ماهانه، تصمیم ۶۴). */
    public const DEFAULT_DEPOSIT_RENT_RATE = 3.00;

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Property, $this>
     */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /**
     * @return HasMany<AgencyRateChange, $this>
     */
    public function rateChanges(): HasMany
    {
        return $this->hasMany(AgencyRateChange::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'property_code_seq' => 'integer',
            'deposit_rent_rate' => 'float',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
