<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

/**
 * مجوزهای ماژول فایل‌ها.
 *
 * مدیر آژانس همهٔ رکوردهای آژانس را می‌بیند و تغییر می‌دهد؛ مشاور فقط
 * رکوردهای تخصیص‌یافته به خودش، مگر آنکه access_scope او agency باشد.
 */
class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Property $property): bool
    {
        return $this->canAccess($user, $property);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Property $property): bool
    {
        return $this->canManage($user, $property);
    }

    public function archive(User $user, Property $property): bool
    {
        return $this->canManage($user, $property);
    }

    /**
     * مشاهدهٔ صفحهٔ تطبیق معکوس همان قاعدهٔ مشاهدهٔ ملک است.
     */
    public function matching(User $user, Property $property): bool
    {
        return $this->canAccess($user, $property);
    }

    public function restore(User $user, Property $property): bool
    {
        return $this->canManage($user, $property);
    }

    private function canAccess(User $user, Property $property): bool
    {
        if ((int) $property->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->hasAgencyWideAccess()
            || (int) $property->assigned_user_id === (int) $user->id;
    }

    /**
     * ویرایش و آرشیو فقط برای مدیر آژانس یا مالک رکورد (تصمیم ۱۵).
     * مشاور با access_scope=agency فقط مشاهده می‌کند، نه ویرایش.
     */
    private function canManage(User $user, Property $property): bool
    {
        if ((int) $property->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->isManager()
            || (int) $property->assigned_user_id === (int) $user->id;
    }
}
