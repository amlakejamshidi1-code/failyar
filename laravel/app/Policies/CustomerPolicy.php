<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * مجوزهای ماژول مشتریان.
 *
 * مدیر آژانس همهٔ رکوردهای آژانس را می‌بیند و تغییر می‌دهد؛ مشاور فقط
 * رکوردهای تخصیص‌یافته به خودش، مگر آنکه access_scope او agency باشد.
 */
class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->canAccess($user, $customer);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->canManage($user, $customer);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->canManage($user, $customer);
    }

    public function restore(User $user, Customer $customer): bool
    {
        return $this->canManage($user, $customer);
    }

    public function forceDelete(User $user, Customer $customer): bool
    {
        // حذف دائمی فقط توسط مدیر آژانس و با تأیید جداگانه
        return $user->isManager() && (int) $customer->agency_id === (int) $user->agency_id;
    }

    private function canAccess(User $user, Customer $customer): bool
    {
        if ((int) $customer->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->hasAgencyWideAccess()
            || (int) $customer->assigned_user_id === (int) $user->id;
    }

    /**
     * ویرایش و حذف فقط برای مدیر آژانس یا مالک رکورد (تصمیم ۱۵).
     * مشاور با access_scope=agency فقط مشاهده می‌کند، نه ویرایش.
     */
    private function canManage(User $user, Customer $customer): bool
    {
        if ((int) $customer->agency_id !== (int) $user->agency_id) {
            return false;
        }

        return $user->isManager()
            || (int) $customer->assigned_user_id === (int) $user->id;
    }
}