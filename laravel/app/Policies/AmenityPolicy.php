<?php

namespace App\Policies;

use App\Models\Amenity;
use App\Models\User;

/**
 * مجوزهای تنظیمات امکانات.
 *
 * فقط مدیر آژانس می‌تواند امکانات را مدیریت کند؛ مشاور — حتی با
 * دسترسی فراگیر — به تنظیمات امکانات دسترسی ندارد.
 */
class AmenityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isManager();
    }

    public function view(User $user, Amenity $amenity): bool
    {
        return $this->manages($user, $amenity);
    }

    public function create(User $user): bool
    {
        return $user->isManager();
    }

    public function update(User $user, Amenity $amenity): bool
    {
        return $this->manages($user, $amenity);
    }

    public function delete(User $user, Amenity $amenity): bool
    {
        return $this->manages($user, $amenity);
    }

    public function restore(User $user, Amenity $amenity): bool
    {
        return $this->manages($user, $amenity);
    }

    public function forceDelete(User $user, Amenity $amenity): bool
    {
        return $this->manages($user, $amenity);
    }

    public function toggle(User $user, Amenity $amenity): bool
    {
        return $this->manages($user, $amenity);
    }

    public function reorder(User $user): bool
    {
        return $user->isManager();
    }

    private function manages(User $user, Amenity $amenity): bool
    {
        return $user->isManager()
            && (int) $amenity->agency_id === (int) $user->agency_id;
    }
}
