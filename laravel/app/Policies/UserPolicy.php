<?php

namespace App\Policies;

use App\Models\User;

/**
 * مجوزهای مدیریت اعضای آژانس — فقط مدیر همان آژانس.
 *
 * رکورد آژانس دیگر هرگز به این مرحله نمی‌رسد؛ کنترلر پیش از authorize با ۴۰۴ رد می‌کند.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, User $target): bool
    {
        return $user->isManager() && (int) $target->agency_id === (int) $user->agency_id;
    }

    public function toggle(User $user, User $target): bool
    {
        return $this->update($user, $target);
    }
}
