<?php

namespace App\Policies;

use App\Models\Demand;
use App\Models\User;

/**
 * مجوزهای ماژول تقاضاها.
 *
 * مدیر آژانس همهٔ تقاضاهای آژانس را می‌بیند و تغییر می‌دهد؛ مشاور فقط
 * تقاضاهای تخصیص‌یافته به خودش، مگر آنکه access_scope او agency باشد.
 */
class DemandPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Demand $demand): bool
    {
        return $this->canAccess($user, $demand);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Demand $demand): bool
    {
        return $this->canManage($user, $demand);
    }

    public function delete(User $user, Demand $demand): bool
    {
        return $this->canManage($user, $demand);
    }

    public function close(User $user, Demand $demand): bool
    {
        return $this->canManage($user, $demand);
    }

    public function reopen(User $user, Demand $demand): bool
    {
        return $this->canManage($user, $demand);
    }

    /**
     * مشاهدهٔ صفحهٔ تطبیق همان قاعدهٔ مشاهدهٔ تقاضاست.
     */
    public function matching(User $user, Demand $demand): bool
    {
        return $this->canAccess($user, $demand);
    }

    public function connect(User $user, Demand $demand): bool
    {
        return $this->canManage($user, $demand);
    }

    public function restore(User $user, Demand $demand): bool
    {
        return $this->canManage($user, $demand);
    }

    public function forceDelete(User $user, Demand $demand): bool
    {
        return $user->isManager() && (int) $demand->agency_id === (int) $user->agency_id;
    }

    private function canAccess(User $user, Demand $demand): bool
    {
        if ((int) $demand->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->hasAgencyWideAccess()
            || (int) $demand->assigned_user_id === (int) $user->id;
    }

    /**
     * ویرایش، حذف و بستن فقط برای مدیر آژانس یا مالک رکورد (تصمیم ۱۵).
     */
    private function canManage(User $user, Demand $demand): bool
    {
        if ((int) $demand->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->isManager()
            || (int) $demand->assigned_user_id === (int) $user->id;
    }
}
