<?php

namespace App\Concerns;

use App\Models\Agency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use LogicException;

/**
 * جداسازی داده‌های آژانس.
 *
 * هر مدلی که این تِرِیت را داشته باشد:
 * - کوئری‌هایش به agency_id کاربر احراز‌شده محدود می‌شود.
 * - هنگام ایجاد، agency_id از کاربر جاری پر می‌شود.
 * - انتساب به آژانس دیگر رد می‌شود.
 */
trait BelongsToAgency
{
    public static function bootBelongsToAgency(): void
    {
        static::addGlobalScope('agency', function (Builder $builder): void {
            $agencyId = self::currentAgencyId();

            if ($agencyId === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->getModel()->qualifyColumn('agency_id'), $agencyId);
        });

        static::creating(function ($model): void {
            $agencyId = self::currentAgencyId();

            if ($model->getAttribute('agency_id') === null) {
                if ($agencyId !== null) {
                    $model->setAttribute('agency_id', $agencyId);
                }

                return;
            }

            // زمینه‌های بدون کاربر (کنسول یا فرمان) تنها با مقدار صریح مجازند.
            if ($agencyId !== null && (int) $model->getAttribute('agency_id') !== $agencyId) {
                throw new LogicException('ثبت رکورد برای آژانس دیگر مجاز نیست.');
            }
        });
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    private static function currentAgencyId(): ?int
    {
        $agencyId = Auth::user()?->getAttribute('agency_id');

        return $agencyId === null ? null : (int) $agencyId;
    }
}
