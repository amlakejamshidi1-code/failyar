<?php

namespace App\Policies;

use App\Models\FollowUp;
use App\Models\User;

/**
 * مجوزهای ماژول پیگیری‌ها.
 *
 * مدیر آژانس همهٔ پیگیری‌های آژانس را می‌بیند و تغییر می‌دهد؛ مشاور فقط
 * پیگیری‌های تخصیص‌یافته به خودش، مگر آنکه access_scope او agency باشد.
 */
class FollowUpPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FollowUp $followUp): bool
    {
        return $this->canAccess($user, $followUp);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, FollowUp $followUp): bool
    {
        return $this->canManage($user, $followUp);
    }

    public function delete(User $user, FollowUp $followUp): bool
    {
        return $this->canManage($user, $followUp);
    }

    public function complete(User $user, FollowUp $followUp): bool
    {
        return $this->canManage($user, $followUp);
    }

    public function reopen(User $user, FollowUp $followUp): bool
    {
        return $this->canManage($user, $followUp);
    }

    private function canAccess(User $user, FollowUp $followUp): bool
    {
        if ((int) $followUp->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->hasAgencyWideAccess()
            || (int) $followUp->assigned_user_id === (int) $user->id;
    }

    /**
     * ویرایش، تکمیل و حذف فقط برای مدیر آژانس یا مالک رکورد (تصمیم ۱۵).
     */
    private function canManage(User $user, FollowUp $followUp): bool
    {
        if ((int) $followUp->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->isManager()
            || (int) $followUp->assigned_user_id === (int) $user->id;
    }
}
