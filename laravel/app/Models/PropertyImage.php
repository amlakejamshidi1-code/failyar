<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Database\Factories\PropertyImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * تصویر ملک.
 *
 * مسیرها فقط توسط برنامه ساخته و خوانده می‌شوند و هرگز از ورودی درخواست
 * نمی‌آیند؛ agency_id نیز مانند بقیهٔ مدل‌ها از نشست تعیین می‌شود.
 */
#[Fillable(['property_id', 'sort_order', 'path', 'thumb_path', 'width', 'height', 'size_bytes'])]
class PropertyImage extends Model
{
    /** @use HasFactory<PropertyImageFactory> */
    use BelongsToAgency, HasFactory;

    /**
     * @return BelongsTo<Property, $this>
     */
    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'property_id' => 'integer',
            'sort_order' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
        ];
    }
}
