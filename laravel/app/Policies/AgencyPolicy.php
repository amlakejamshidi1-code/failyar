<?php

namespace App\Policies;

use App\Models\Agency;
use App\Models\User;

/**
 * مجوز ویرایش اطلاعات آژانس — فقط مدیر همان آژانس.
 */
class AgencyPolicy
{
    public function update(User $user, Agency $agency): bool
    {
        return $user->isManager() && (int) $agency->id === (int) $user->agency_id;
    }
}
