<?php

namespace App\Models;

use App\Concerns\BelongsToAgency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * تاریخچهٔ تغییر نرخ تبدیل ودیعه به اجارهٔ معادل (تصمیم ۶۴).
 *
 * هر ردیف مقدار قبلی، مقدار جدید، کاربر تغییردهنده و تاریخ تغییر را نگه می‌دارد.
 */
class AgencyRateChange extends Model
{
    use BelongsToAgency;

    protected $fillable = ['old_rate', 'new_rate', 'changed_by_user_id'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_rate' => 'float',
            'new_rate' => 'float',
            'changed_by_user_id' => 'integer',
        ];
    }
}
